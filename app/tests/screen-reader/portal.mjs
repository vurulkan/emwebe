import { Session, nvda, sleep } from "./lib.mjs";
import { readFileSync, writeFileSync } from "node:fs";

const mode = process.argv[2] || "normal";
const reduced = mode !== "normal";
const B = process.env.BASE;
const accounts = readFileSync(new URL("../../../TEST-ACCOUNTS.md", import.meta.url), "utf8");
const cred = (email) => accounts.match(new RegExp(email.replace(".", "\\.") + " \\| `([^`]+)`"))[1];
const TITLE = `SR check ${mode} · delete after test`;
const s = new Session();
const K = () => nvda.keyboardCommands;
const settle = reduced ? 6000 : 2500;
let error = null, postId = null;

async function signIn(email) {
  const ctx = await s.browser.newContext({ viewport: null, reducedMotion: reduced ? "reduce" : "no-preference", locale: "en-GB" });
  const page = await ctx.newPage();
  if (reduced) {
    const cdp = await ctx.newCDPSession(page);
    await cdp.send("Network.enable");
    await cdp.send("Network.emulateNetworkConditions", { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 94000 });
  }
  page.on("dialog", (d) => d.accept());
  await page.goto(B + "/login");
  await page.fill("input[name=email]", email);
  await page.fill("input[name=password]", cred(email));
  await Promise.all([page.waitForNavigation(), page.click("button.btn")]);
  return page;
}

try {
  await s.start({ reducedMotion: reduced ? "reduce" : "no-preference", slow: reduced });
  const teacher = await signIn("tr@emwebe.test");
  s.page = teacher;

  // Block editor.
  await s.goto(B + "/portal/new", settle);
  s.mark("Editor · headings");
  for (let i = 0; i < 4; i++) await s.perform(K().moveToNextHeading, "H", 900);
  s.mark("Editor · first controls (Tab)");
  await s.page.locator("input[name=title]").focus();
  await sleep(900);
  await s.capture("focus Title", async () => {}, 300);
  for (let i = 0; i < 6; i++) await s.press("Tab", "Tab", 1000);
  s.mark("Editor · autosave status");
  await s.page.selectOption("select[name=kind]", "activities");
  await s.page.fill("textarea[name=materials]", "Coloured cards");
  await s.page.fill("input[name=title]", TITLE);
  await s.page.locator("textarea[name='blocks[0][text]']").focus();
  await sleep(600);
  await s.capture("fill block 1 text, wait for autosave", () => s.page.fill("textarea[name='blocks[0][text]']", "First paragraph for the screen reader check."), reduced ? 9000 : 5000);
  postId = (s.page.url().match(/posts\/(\d+)/) || [])[1] || null;
  s.mark("Editor · add, move, remove, undo");
  await s.page.locator("#addBlock").focus();
  await sleep(900);
  await s.press("Enter", "Enter on + Add block", 1800);
  await s.page.fill("textarea[name='blocks[1][text]']", "Second paragraph.");
  await s.page.locator("#blocks > .block").nth(1).locator("[data-move=up]").focus();
  await sleep(900);
  await s.press("Enter", "Enter on Move up (block 2)", 1800);
  await s.page.locator("#blocks > .block").nth(0).locator("[data-move=remove]").focus();
  await sleep(900);
  await s.press("Enter", "Enter on Remove (block 1)", 1800);
  await s.page.locator("#undo").focus();
  await sleep(900);
  await s.press("Enter", "Enter on Undo removal", 1800);
  await s.capture("wait for autosave", async () => {}, reduced ? 8000 : 4500);
  postId = postId || (s.page.url().match(/posts\/(\d+)/) || [])[1] || null;

  s.mark("Editor · Save & preview, Send for review");
  await s.page.getByRole("button", { name: "Save & preview" }).focus();
  await sleep(900);
  await s.capture("Enter on Save & preview", async () => { await nvda.press("Enter"); await s.page.waitForURL(/preview/); }, settle);
  postId = (s.page.url().match(/posts\/(\d+)/) || [])[1];
  await s.page.getByRole("button", { name: "Send for review" }).focus();
  await sleep(900);
  await s.capture("Enter on Send for review", async () => { await nvda.press("Enter"); await s.page.waitForURL(/\/portal$/); }, settle);

  // Administrator queue and decisions.
  const admin = await signIn("admin1@emwebe.test");
  s.page = admin;
  await s.goto(B + "/portal", settle);
  s.mark("Queue · headings");
  for (let i = 0; i < 4; i++) await s.perform(K().moveToNextHeading, "H", 900);
  s.mark("Queue · open review");
  await s.page.locator(`a[href="/portal/posts/${postId}/preview"]`).last().focus();
  await sleep(900);
  await s.capture("focus Review link", async () => {}, 300);
  await s.capture("Enter on Review", async () => { await nvda.press("Enter"); await s.page.waitForURL(/preview/); }, settle);
  for (let i = 0; i < 5; i++) await s.perform(K().moveToNextHeading, "H", 900);
  s.mark("Queue · Request changes without feedback");
  await s.page.locator("textarea[name=feedback]").focus();
  await sleep(900);
  await s.capture("focus Feedback field", async () => {}, 300);
  await s.page.getByRole("button", { name: "Request changes" }).focus();
  await sleep(900);
  await s.capture("Enter on Request changes (empty)", async () => { await nvda.press("Enter"); await s.page.waitForLoadState("load"); }, settle);
  s.mark("Queue · Request changes with feedback");
  await s.page.fill("textarea[name=feedback]", "SR check: please add a seated option.");
  await s.page.getByRole("button", { name: "Request changes" }).focus();
  await sleep(900);
  await s.capture("Enter on Request changes", async () => { await nvda.press("Enter"); await s.page.waitForURL(/\/portal$/); }, settle);

  // Teacher hears the private note.
  s.page = teacher;
  await s.goto(B + `/portal/posts/${postId}`, settle);
  s.mark("Editor · returned note");
  await s.page.waitForSelector("h1");
  await sleep(1500);
  await s.press("Control+Home", "Ctrl+Home", 1000);
  await s.perform(K().moveToNextHeadingLevel1, "1 (next h1)", 1200);
  for (let i = 0; i < 2; i++) await s.press("ArrowDown", "Down arrow", 1000);
} catch (e) {
  error = e.message;
  console.error("ERROR", e.message);
} finally {
  // Clean up only this test post.
  if (postId) {
    try {
      const t = s.page && (await s.browser.contexts()[1]?.pages()[0]);
      const page = t || s.page;
      await page.goto(B + "/portal");
      const row = page.locator("section.panel", { hasText: TITLE });
      if (await row.getByRole("button", { name: "Move to draft" }).count()) {
        await Promise.all([page.waitForLoadState("load"), row.getByRole("button", { name: "Move to draft" }).click()]);
        await page.waitForTimeout(800);
      }
      await Promise.all([page.waitForLoadState("load"), page.locator("section.panel", { hasText: TITLE }).getByRole("button", { name: "Delete draft" }).click()]);
      await page.waitForTimeout(800);
      s.log.push({ section: "cleanup", step: "remaining rows with test title", spoken: [String(await page.locator("section.panel", { hasText: TITLE }).count())] });
    } catch (e) { s.log.push({ section: "cleanup", step: "failed", spoken: [e.message] }); }
  }
  await s.stop();
}
const out = { mode, error, postId, log: s.log };
writeFileSync(new URL(`./result-portal-${mode}.json`, import.meta.url), JSON.stringify(out, null, 1));
for (const l of s.log) if (l.step !== "—") console.log("[" + l.section + "] " + l.step + " => " + l.spoken.join(" | ").slice(0, 260));
console.log("error=" + error + " postId=" + postId);
