import re
import pathlib
import sys

plan_path = pathlib.Path(sys.argv[1])
n = int(sys.argv[2])
out_path = pathlib.Path(sys.argv[3]) if len(sys.argv) > 3 else pathlib.Path(f".superpowers/sdd/task-{n}-brief.md")

plan = plan_path.read_text(encoding="utf-8")
out_lines = []
intask = False
infence = False
for line in plan.splitlines(keepends=True):
    if line.startswith("```"):
        infence = not infence
    m = re.match(r"^#+[ \t]+Task[ \t]+(\d+)", line)
    if not infence and m:
        intask = int(m.group(1)) == n
    if intask:
        out_lines.append(line)

if not out_lines:
    raise SystemExit(f"task {n} not found in {plan_path}")

out_path.parent.mkdir(parents=True, exist_ok=True)
out_path.write_text("".join(out_lines), encoding="utf-8")
print(f"wrote {out_path}: {len(out_lines)} lines")
