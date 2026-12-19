// M5.2 NVDA checks against the dev site. Windows only, local Chrome, never production.
// Setup:  npm install && npx @guidepup/setup setup && npx @guidepup/setup install nvda
//         Set loggingLevel = IO in %LOCALAPPDATA%\guidepup\nvda\all\<version>\extracted\userConfig\nvda.ini
// Run:    $env:BASE = '<dev site>'; node public.mjs normal|reduced; node portal.mjs normal|reduced
//         Copy-Item $env:TEMP\nvda.log nvda-public-normal.log; node merge.mjs result-public-normal.json nvda-public-normal.log
// Guidepup's own phrase log misses speech that is not tied to a command. Use the NVDA IO log as evidence.
// Keys are sent only while the test browser is in the foreground (fg.ps1). portal.mjs creates and deletes one marked post.
import { nvda } from "@guidepup/guidepup";
import { chromium } from "@playwright/test";
import { spawn } from "node:child_process";
import { fileURLToPath } from "node:url";
import { dirname, join } from "node:path";
import readline from "node:readline";

const here = dirname(fileURLToPath(import.meta.url));
export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// Foreground guard: a PowerShell helper answers "title" and "activate <prefix>".
const ps = spawn("powershell.exe", ["-NoProfile", "-ExecutionPolicy", "Bypass", "-File", join(here, "fg.ps1")], { stdio: ["pipe", "pipe", "inherit"] });
const rl = readline.createInterface({ input: ps.stdout });
const waiting = [];
rl.on("line", (l) => waiting.shift()?.(l));
const ask = (cmd) => new Promise((res) => { waiting.push(res); ps.stdin.write(cmd + "\n"); });

export class Session {
  constructor() { this.log = []; this.section = "start"; }

  async start({ reducedMotion = "no-preference", slow = false } = {}) {
    await nvda.start();
    this.browser = await chromium.launch({ channel: "chrome", headless: false, args: ["--start-maximized", "--force-renderer-accessibility", "--disable-features=Translate,PasswordManagerOnboarding", "--unsafely-treat-insecure-origin-as-secure=" + process.env.BASE, "--password-store=basic", "--disable-save-password-bubble"] });
    this.context = await this.browser.newContext({ viewport: null, reducedMotion, locale: "en-GB" });
    this.page = await this.context.newPage();
    if (slow) {
      const cdp = await this.context.newCDPSession(this.page);
      await cdp.send("Network.enable");
      // Roughly "Slow 4G": 150 ms latency, 1.6 Mbps down, 750 kbps up.
      await cdp.send("Network.emulateNetworkConditions", { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 94000 });
    }
  }

  async guard() {
    const title = await this.page.title();
    const prefix = title.slice(0, 40);
    let [proc, fg] = (await ask("title")).split("|");
    if (proc === "chrome" && fg.startsWith(prefix)) return;
    const [ok] = (await ask("activate " + prefix)).split("|");
    await sleep(400);
    [proc, fg] = (await ask("title")).split("|");
    if (ok !== "ok" || proc !== "chrome" || !fg.startsWith(prefix)) {
      throw new Error(`Foreground is not the test browser (${proc}). Stopping before sending keys.`);
    }
  }

  async goto(url, settle = 2500) {
    await this.page.goto(url, { waitUntil: "load" });
    await this.page.bringToFront();
    await sleep(settle);
    await this.guard();
    await nvda.clearSpokenPhraseLog();
  }

  mark(section) { this.section = section; this.log.push({ section, step: "—", spoken: [], t: Date.now() }); }

  async capture(step, fn, wait = 700) {
    await this.guard();
    await nvda.clearSpokenPhraseLog();
    const t = Date.now();
    await fn();
    await sleep(wait);
    const spoken = (await nvda.spokenPhraseLog()).filter((s) => s && s.trim());
    this.log.push({ section: this.section, step, spoken, t });
    return spoken;
  }

  press(key, label = key, wait) { return this.capture(label, () => nvda.press(key), wait); }
  perform(cmd, label, wait) { return this.capture(label, () => nvda.perform(cmd), wait); }
  type(text, label = "type") { return this.capture(label, () => nvda.type(text), 400); }

  async stop() {
    try { await this.browser?.close(); } catch {}
    try { await nvda.stop(); } catch {}
    ps.stdin.end();
  }
}

export { nvda };
