import { Session, nvda, sleep } from "./lib.mjs";
import { writeFileSync } from "node:fs";

const mode = process.argv[2] || "normal";
const reduced = mode !== "normal";
const B = process.env.BASE;
const s = new Session();
const K = () => nvda.keyboardCommands;
let error = null;
try {
  await s.start({ reducedMotion: reduced ? "reduce" : "no-preference", slow: reduced });

  // 1. Sign-in form: order, labels, error message.
  await s.goto(B + "/login", reduced ? 6000 : 2500);
  s.mark("Sign in · Tab order");
  for (let i = 0; i < 6; i++) await s.press("Tab", "Tab", 1200);
  s.mark("Sign in · wrong password");
  await s.page.fill("input[name=email]", "sr-check@emwebe.test");
  await s.page.fill("input[name=password]", "not-the-password");
  await s.page.getByRole("button", { name: "Sign in" }).focus();
  await sleep(900);
  await s.capture("Enter on Sign in (wrong password)", async () => { await nvda.press("Enter"); await s.page.waitForLoadState("load"); }, reduced ? 6000 : 3500);
  await s.perform(K().moveToNextHeading, "H", 1200);
  await s.press("ArrowDown", "Down arrow", 1200);
  await s.press("ArrowDown", "Down arrow", 1200);
  await s.press("Tab", "Tab", 1200);
  await s.perform(K().reportCurrentFocus, "NVDA+Tab", 1200);

  // 2. Home page headings.
  await s.goto(B + "/", reduced ? 8000 : 3000);
  s.mark("Home · headings (H)");
  for (let i = 0; i < 8; i++) await s.perform(K().moveToNextHeading, "H", 900);
  s.mark("Home · landmarks (D)");
  for (let i = 0; i < 4; i++) await s.perform(K().moveToNextLandmark, "D", 900);

  // 3. Activities archive: filter result announcements.
  await s.goto(B + "/#activities", reduced ? 8000 : 3000);
  s.mark("Activities · topic filter");
  await s.page.getByRole("button", { name: "Arts", exact: true }).focus();
  await sleep(900);
  await s.press("Enter", "Enter on Arts", 2000);
  await s.press("Tab", "Tab", 1000);
  await s.press("Enter", "Enter on Sports", 2000);
  s.mark("Activities · search without results");
  await s.page.getByRole("button", { name: "All", exact: true }).click();
  await s.page.locator("main input[type=search], main input[aria-label=Search]").first().focus();
  await sleep(900);
  await s.capture("fill zzqx (one input event)", () => s.page.fill("#search", "zzqx"), 3000);
  await s.press("Tab", "Tab to next control", 1200);
  await s.perform(K().reportCurrentFocus, "NVDA+Tab", 1200);
  s.log.push({ section: s.section, step: "#results text (DOM check)", spoken: [await s.page.locator("#results").innerText()] });
  s.mark("Activities · clear filters");
  await s.page.getByRole("button", { name: "Clear filters" }).focus();
  await sleep(900);
  await s.press("Enter", "Enter on Clear filters", 2000);

  // 4. Guidebook detail: photo viewer counter and focus return.
  await s.goto(B + "/resources/guidebook/demo-10-making-art-accessible", reduced ? 8000 : 3000);
  s.mark("Detail · headings (H)");
  for (let i = 0; i < 5; i++) await s.perform(K().moveToNextHeading, "H", 900);
  s.mark("Detail · photo viewer");
  await s.page.locator(".gallery .photo-link").first().focus();
  await sleep(900);
  await s.press("Enter", "Enter opens photo", 2000);
  await s.press("ArrowRight", "Right arrow", 1400);
  await s.press("ArrowRight", "Right arrow", 1400);
  await s.press("ArrowLeft", "Left arrow", 1400);
  await s.press("Tab", "Tab inside dialog", 1000);
  await s.press("Escape", "Escape closes", 2000);
  s.mark("Detail · rapid Escape while opening");
  await s.capture("Enter then Escape after 80 ms", async () => { await nvda.press("Enter"); await sleep(80); await nvda.press("Escape"); }, 2000);
  const focused = await s.page.evaluate(() => document.activeElement?.getAttribute("aria-label") || document.activeElement?.tagName);
  s.log.push({ section: s.section, step: "document.activeElement (DOM check)", spoken: [focused] });
} catch (e) {
  error = e.message;
  console.error("ERROR", e.message);
} finally {
  await s.stop();
}
const out = { mode, reducedMotion: reduced, slowNetwork: reduced, error, log: s.log };
writeFileSync(new URL(`./result-public-${mode}.json`, import.meta.url), JSON.stringify(out, null, 1));
console.log(JSON.stringify(out, null, 1));
