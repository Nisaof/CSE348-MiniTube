# MiniTube — Nisa Of (CSE348)

## Quick Start

1. Start **Apache + MySQL** (XAMPP/MAMP or local stack).
2. Copy this folder into your web root, e.g. `htdocs/CSE348-MiniTube`.
3. Update `config.php` if your MySQL password is not `mysql`.
4. Open `http://localhost/CSE348-MiniTube/index.html`.
5. Click **Initialize Database**.
6. Login with e.g. `ahmet1` / `pass1` (user #1 pattern: `{firstName}{id}` / `pass{id}`).

## Submission Checklist

**Student:** Nisa Of

- `NisaOf_ER.pdf` ← export `diagrams/ER_DIAGRAM.md`
- `NisaOf_Relational.pdf` ← export `diagrams/RELATIONAL_DIAGRAM.md`
- `NisaOf_ActionFlow.pdf` ← export `diagrams/ACTION_FLOW.md`
- `NisaOf.zip` ← all PHP/HTML/SQL/data files (exclude huge local media)

## Demo Login Examples

| Username | Password | Full name (approx.) |
|---|---|---|
| ahmet1 | pass1 | Ahmet … |
| mehmet2 | pass2 | Mehmet … |
| ayse3 | pass3 | Ayşe … |
| fatma4 | pass4 | Fatma … |

## Regenerate Seed Only

```bash
php generate_data.php
```
