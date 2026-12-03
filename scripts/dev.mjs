// `npm run dev` — serve the site with PHP's built-in server, Vite-style.
// PORT=9000 npm run dev   to use another port
// PHP=C:\path\php.exe     to use another PHP binary
import { spawn } from "node:child_process";
import { existsSync } from "node:fs";
import { networkInterfaces } from "node:os";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const port = Number(process.env.PORT) || 8000;
const php =
  process.env.PHP ||
  [String.raw`C:\xampp\php\php.exe`, "/opt/lampp/bin/php", "/Applications/XAMPP/bin/php"].find(existsSync) ||
  "php";

const lan = Object.values(networkInterfaces())
  .flat()
  .filter((n) => n && n.family === "IPv4" && !n.internal)
  .map((n) => n.address);

console.log(`
  FistonPort dev server (PHP built-in)

  Local:    http://localhost:${port}/
  Portal:   http://localhost:${port}/portal/
${lan.map((ip) => `  Network:  http://${ip}:${port}/`).join("\n")}

  The portal still needs MySQL running in XAMPP. Press Ctrl+C to stop.
`);

const server = spawn(php, ["-S", `0.0.0.0:${port}`, "-t", root, join(root, "router.php")], {
  cwd: root,
  stdio: "inherit",
});

server.on("error", (err) => {
  console.error(`Could not start PHP (${php}): ${err.message}\nSet the PHP environment variable to your php.exe path.`);
  process.exit(1);
});
server.on("exit", (code) => process.exit(code ?? 0));
for (const sig of ["SIGINT", "SIGTERM"]) process.on(sig, () => server.kill());
