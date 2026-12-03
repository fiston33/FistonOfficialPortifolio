// Public HTTPS link via a Cloudflare quick tunnel (no account needed).
//   npm run tunnel       -> XAMPP Apache on port 80 (recommended, honours .htaccess)
//   npm run tunnel:dev   -> `npm run dev` server on port 8000 (start it first)
// Override the port with PORT=xxxx. Press Ctrl+C to close the tunnel.
import { spawn } from "node:child_process";
import { existsSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { bin, install } from "cloudflared";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const mode = process.argv[2] === "dev" ? "dev" : "apache";
const port = Number(process.env.PORT) || (mode === "dev" ? 8000 : 80);
const base = mode === "dev" ? "/" : "/FistonPort/";
const target = `http://localhost:${port}`;

// Make sure something is answering locally before opening it to the internet.
try {
  await fetch(target + base, { signal: AbortSignal.timeout(3000) });
} catch {
  console.error(
    mode === "dev"
      ? `Nothing is listening on ${target}. Run "npm run dev" in another terminal first.`
      : `Apache is not answering on ${target}. Start Apache in the XAMPP Control Panel first.`,
  );
  process.exit(1);
}

if (!existsSync(join(root, "portal", "data", "installed.lock"))) {
  console.warn(
    "\n  WARNING: the portal is not installed yet. Anyone with the link could open\n" +
      "  portal/install.php and create the admin account. Run the installer locally first.\n",
  );
}

if (!existsSync(bin)) {
  console.log("Downloading cloudflared (first run only)...");
  await install(bin);
}

console.log(`Opening a tunnel to ${target} ...`);
const cf = spawn(bin, ["tunnel", "--no-autoupdate", "--url", target], { stdio: ["ignore", "pipe", "pipe"] });

let shown = false;
const watch = (chunk) => {
  const text = chunk.toString();
  if (process.env.DEBUG) process.stderr.write(text);
  const m = !shown && text.match(/https:\/\/[a-z0-9-]+\.trycloudflare\.com/);
  if (m) {
    shown = true;
    console.log(`
  Public links (anyone with them can open the site):

  Portfolio:  ${m[0]}${base}
  Portal:     ${m[0]}${base}portal/

  Press Ctrl+C to close the tunnel.
`);
  }
  if (/\b(ERR|error)\b/.test(text) && !process.env.DEBUG) process.stderr.write(text);
};
cf.stdout.on("data", watch);
cf.stderr.on("data", watch);

cf.on("exit", (code) => process.exit(code ?? 0));
for (const sig of ["SIGINT", "SIGTERM"]) process.on(sig, () => cf.kill());
