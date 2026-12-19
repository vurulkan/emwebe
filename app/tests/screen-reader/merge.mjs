// node merge.mjs result.json nvda.log  -> prints each step with NVDA log speech in its time window
import { readFileSync } from "node:fs";
const [res, logFile] = process.argv.slice(2);
const r = JSON.parse(readFileSync(res, "utf8"));
const lines = readFileSync(logFile, "utf8").split(/\r?\n/);
const day = new Date(r.log.find((l) => l.t)?.t ?? Date.now());
const speech = [];
for (let i = 0; i < lines.length; i++) {
  const m = lines[i].match(/^IO - speech\.speech\.speak \((\d\d):(\d\d):(\d\d)\.(\d+)\)/);
  if (!m || !lines[i + 1]?.startsWith("Speaking")) continue;
  const d = new Date(day); d.setHours(+m[1], +m[2], +m[3], +m[4].slice(0, 3));
  const text = [...lines[i + 1].matchAll(/'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)"/g)].map((x) => x[1] ?? x[2]).filter((x) => x.trim()).join(", ");
  speech.push({ t: d.getTime(), text });
}
const steps = r.log.filter((l) => l.t);
for (let i = 0; i < steps.length; i++) {
  const a = steps[i].t, b = steps[i + 1]?.t ?? Infinity;
  if (steps[i].step === "—") { console.log(`\n## ${steps[i].section}`); continue; }
  const said = speech.filter((x) => x.t >= a && x.t < b).map((x) => x.text);
  console.log(`- ${steps[i].step}: ${said.join(" ‖ ").slice(0, 400) || "(silence)"}`);
}
