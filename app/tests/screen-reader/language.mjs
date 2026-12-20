// M7.9 NVDA check: changing the language on the site, the sign-in page and the portal bar.
// Run against a copy with six languages on (EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el), never production:
//   $env:BASE = '<copy>'; node language.mjs; Copy-Item $env:TEMP\nvda.log nvda-language.log; node merge.mjs result-language.json nvda-language.log
// Signs in as "Yönetici 1" from TEST-ACCOUNTS.md and leaves that account's language on English.
import { Session, nvda, sleep } from "./lib.mjs";
import { readFileSync, writeFileSync } from "node:fs";

const B = process.env.BASE;
const accounts = readFileSync(new URL("../../../TEST-ACCOUNTS.md", import.meta.url), "utf8");
const [, email, password] = accounts.match(/Yönetici 1 \| (\S+) \| `([^`]+)`/);
const s = new Session();
const K = () => nvda.keyboardCommands;
const lang = () => s.page.evaluate(() => document.documentElement.lang);
let error = null;

// Opens the language menu from its button and walks the list; Enter on the target language.
async function choose(summary, target) {
  await s.page.locator(summary).focus();
  await sleep(900);
  await s.press("Enter", "Enter opens the language menu", 1500);
  for (let i = 0; i < 6; i++) {
    await s.press("Tab", "Tab", 1100);
    const here = await s.page.evaluate(() => document.activeElement?.getAttribute("lang"));
    if (here === target) break;
  }
  await s.capture(`Enter on ${target}`, async () => { await nvda.press("Enter"); await s.page.waitForLoadState("load"); }, 3500);
  await s.guard();
  s.log.push({ section: s.section, step: "html lang (DOM check)", spoken: [await lang()] });
  await s.perform(K().moveToNextHeading, "H", 1200);
}

try {
  await s.start();

  s.mark("Site · English to Greek");
  await s.goto(B + "/", 3000);
  await choose("header .lang-menu summary", "el");
  s.mark("Site · Escape closes the menu");
  await s.page.locator("header .lang-menu summary").focus();
  await sleep(900);
  await s.press("Enter", "Enter opens the language menu", 1500);
  await s.press("Escape", "Escape", 1500);
  s.log.push({ section: s.section, step: "focus after Escape (DOM check)", spoken: [await s.page.evaluate(() => document.activeElement?.closest("summary") ? "summary" : document.activeElement?.tagName)] });

  s.mark("Sign-in page · English to Turkish");
  await s.goto(B + "/login?lang=en", 2500);
  await choose(".gateway-top .lang-menu summary", "tr");

  s.mark("Portal bar · English to Polish");
  await s.page.goto(B + "/login?lang=en");
  await s.page.fill("input[name=email]", email);
  await s.page.fill("input[name=password]", password);
  await Promise.all([s.page.waitForNavigation(), s.page.click("#signin .btn")]);
  await s.goto(B + "/portal/account", 2500);
  await choose(".deskbar .lang-menu summary", "pl");
} catch (e) {
  error = e.message;
  console.error("ERROR", e.message);
} finally {
  try {
    if (s.page && (await s.page.locator('.deskbar .lang-menu button[value="en"]').count())) {
      await Promise.all([s.page.waitForNavigation(), s.page.evaluate(() => document.querySelector('.deskbar .lang-menu button[value="en"]').click())]);
    }
  } catch {}
  await s.stop();
}
const out = { error, log: s.log };
writeFileSync(new URL("./result-language.json", import.meta.url), JSON.stringify(out, null, 1));
console.log(JSON.stringify(out, null, 1));
