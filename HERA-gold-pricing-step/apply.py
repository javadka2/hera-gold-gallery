#!/usr/bin/env python3
"""Apply the HERA gold-pricing/category patch without creating backups."""
from pathlib import Path
import hashlib
import json
import sys

ROOT = Path.cwd()
PATCH_DIR = Path(__file__).resolve().parent
MANIFEST = json.loads((PATCH_DIR / "manifest.json").read_text(encoding="utf-8"))

if not (ROOT / "artisan").is_file() or not (ROOT / "composer.json").is_file():
    print("ERROR: این اسکریپت را از ریشه پروژه HERA اجرا کنید.")
    sys.exit(1)

prerequisite = ROOT / "database/migrations/2026_12_01_000001_remove_unneeded_gold_inventory_fields.php"
if not prerequisite.is_file():
    print("ERROR: ابتدا بسته قبلی حذف فیلدهای غیرضروری طلا را اعمال کنید.")
    print("Missing prerequisite migration:", prerequisite.relative_to(ROOT))
    sys.exit(1)

problems = []
updates = []
for rel, hashes in MANIFEST.items():
    target = ROOT / rel
    current = hashlib.sha256(target.read_bytes()).hexdigest() if target.is_file() else None
    if current == hashes["after_sha256"]:
        continue
    if current != hashes["before_sha256"]:
        problems.append(rel)
    else:
        updates.append(rel)

if problems:
    print("ERROR: فایل‌های زیر با نسخه مورد انتظار این بسته مطابقت ندارند؛ هیچ فایلی تغییر نکرد:")
    for rel in problems:
        print(" -", rel)
    print("برای جلوگیری از بازنویسی تغییرات محلی، بسته اعمال نشد.")
    sys.exit(2)

for rel in updates:
    source = PATCH_DIR / "files" / rel
    target = ROOT / rel
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(source.read_bytes())

print(f"SUCCESS: {len(updates)} فایل به‌روزرسانی شد.")
print("No backup files were created.")
print(".env، Docker Compose و اطلاعات دیتابیس توسط این اسکریپت تغییر نکردند.")
print("مرحله بعد: سرویس‌ها را اجرا کنید، Migration را اجرا کنید و تست‌ها را بگیرید.")
