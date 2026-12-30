"""
Automated static verification for CoinNest Demo (PHP 8 + MySQL + Vanilla JS + CSS).
Uses a proper token scanner (respects single/double-quoted strings and comments).
"""

import pathlib
import re
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
errors = []


def check(cond: bool, msg: str) -> None:
    if not cond:
        errors.append(msg)


def strip_php_strings_and_comments(code: str) -> str:
    out = []
    i = 0
    n = len(code)
    while i < n:
        ch = code[i]
        nxt = code[i + 1] if i + 1 < n else ""
        # Line comment //
        if ch == "/" and nxt == "/":
            i += 2
            while i < n and code[i] != "\n":
                i += 1
            continue
        # Block comment /* ... */
        if ch == "/" and nxt == "*":
            i += 2
            while i + 1 < n and not (code[i] == "*" and code[i + 1] == "/"):
                i += 1
            i += 2
            continue
        # Single-quoted string
        if ch == "'":
            i += 1
            while i < n:
                if code[i] == "\\":
                    i += 2
                    continue
                if code[i] == "'":
                    i += 1
                    break
                i += 1
            out.append("''")
            continue
        # Double-quoted string
        if ch == '"':
            i += 1
            while i < n:
                if code[i] == "\\":
                    i += 2
                    continue
                if code[i] == '"':
                    i += 1
                    break
                i += 1
            out.append('""')
            continue
        out.append(ch)
        i += 1
    return "".join(out)


# 1. CSS & JS balance
for rel in ["assets/css/app.css", "assets/js/app.js"]:
    text = (ROOT / rel).read_text(encoding="utf-8")
    check(text.count("{") == text.count("}"), f"{rel}: unbalanced braces {text.count('{')}/{text.count('}')}")
    check(text.count("(") == text.count(")"), f"{rel}: unbalanced parens {text.count('(')}/{text.count(')')}")

# 2. Required .htaccess protections
for rel in [".htaccess", "config/.htaccess", "includes/.htaccess", "sql/.htaccess", "cache/.htaccess"]:
    p = ROOT / rel
    check(p.is_file(), f"Missing {rel}")
    if p.is_file():
        txt = p.read_text(encoding="utf-8")
        check("denied" in txt.lower() or "F,L" in txt, f"{rel}: missing deny rule")

# 3. Every PHP file syntax balance & security hygiene
php_files = sorted(ROOT.rglob("*.php"))
check(len(php_files) >= 24, f"Expected >=24 PHP files, found {len(php_files)}")

for p in php_files:
    rel = p.relative_to(ROOT).as_posix()
    src = p.read_text(encoding="utf-8")

    check("mysql_query(" not in src, f"{rel}: forbidden mysql_query()")
    check("eval(" not in src, f"{rel}: forbidden eval()")
    check("INTERVAL ? " not in src, f"{rel}: non-portable INTERVAL ? placeholder")

    # Join all PHP tags cleanly
    blocks = re.findall(r"<\?(?:php|=)(.*?)(?:\?>|\Z)", src, re.S)
    clean = strip_php_strings_and_comments("\n".join(blocks))

    check(clean.count("{") == clean.count("}"), f"{rel}: PHP brace mismatch {clean.count('{')}/{clean.count('}')}")
    check(clean.count("(") == clean.count(")"), f"{rel}: PHP paren mismatch {clean.count('(')}/{clean.count(')')}")

    # Colon control structures (if:/endif;, foreach:/endforeach; — avoid ternary colons inside parens)
    ifs = len(re.findall(r"\bif\s*\([^;?]*?\)\s*:", clean))
    endifs = len(re.findall(r"\bendif\s*;", clean))
    fors = len(re.findall(r"\bforeach\s*\([^;?]*?\)\s*:", clean))
    endfors = len(re.findall(r"\bendforeach\s*;", clean))
    check(ifs == endifs, f"{rel}: if:/endif; mismatch {ifs}/{endifs}")
    check(fors == endfors, f"{rel}: foreach:/endforeach; mismatch {fors}/{endfors}")

    # Admin isolation check
    if rel.startswith("admin/"):
        check("define('COIN_AREA', 'admin')" in src, f"{rel}: missing COIN_AREA='admin'")
        if rel not in ("admin/login.php", "admin/verify-otp.php", "admin/setup.php", "admin/logout.php"):
            check("require_admin()" in src, f"{rel}: missing require_admin()")

    # CSRF check on every file handling POST
    if "REQUEST_METHOD" in src and "'POST'" in src:
        check(
            "require_csrf()" in src or "verify_csrf_token(" in src,
            f"{rel}: POST handler missing CSRF verification",
        )

    # Relative PHP href targets exist
    for href in re.findall(r'href="([a-zA-Z0-9_-]+\.php)(?:\?[^"]*)?"', src):
        target = (ROOT / "admin" / href) if rel.startswith("admin/") else (ROOT / href)
        check(target.is_file(), f"{rel}: broken href -> {href}")

# 4. Schema completeness check
schema = (ROOT / "sql/schema.sql").read_text(encoding="utf-8")
expected_tables = [
    "users", "admins", "login_attempts", "password_resets", "coins",
    "holdings", "transactions", "watchlist", "vault_positions",
    "contact_messages", "settings", "payment_requests", "admin_login_otps",
]
for t in expected_tables:
    check(f"CREATE TABLE IF NOT EXISTS `{t}`" in schema, f"schema.sql missing table {t}")

check("INSERT IGNORE INTO `admins`" not in schema, "schema.sql must not ship a hardcoded/fake admin password hash")

# 5. Demo-only notice check
layout = (ROOT / "includes/layout.php").read_text(encoding="utf-8")
check("Demo Only" in layout, "layout.php missing visible Demo Only label")

# 6. No secrets in JS
js = (ROOT / "assets/js/app.js").read_text(encoding="utf-8")
check("CHANGE_ME" not in js and "password_hash" not in js, "app.js must not contain server secrets")

if errors:
    print(f"FAILED ({len(errors)} issues):")
    for err in errors:
        print("  -", err)
    sys.exit(1)

print(f"ALL CHECKS PASSED — {len(php_files)} PHP files, {len(expected_tables)} SQL tables, CSS/JS/security/links verified.")
