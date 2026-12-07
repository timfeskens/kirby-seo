import { readFile, writeFile } from "node:fs/promises";

const root = new URL("../", import.meta.url);
const components = ["fields", "dashboard", "global-settings"];
async function combine(extension) {
  return (await Promise.all(components.map(name => readFile(new URL(`assets/${name}.${extension}`, root), "utf8")))).join("\n");
}

const js = await combine("js");
const css = await combine("css");
const vue3 = await readFile(new URL("scripts/panel-vue3.mjs", root), "utf8");

// Kirby 5 concatenates classic scripts; Kirby 6 imports each plugin as a module.
await writeFile(new URL("index.js", root), js);
await writeFile(new URL("index.css", root), css);
await writeFile(new URL("panel/index.js", root), vue3 + "\n" + js.replaceAll('panel.plugin(', 'register('));
await writeFile(new URL("panel/index.css", root), css);
