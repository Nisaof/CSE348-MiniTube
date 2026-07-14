# Nisa Of - Action Flow Diagram

> Export to PDF as `NisaOf_ActionFlow.pdf`

## Application Action Flow

```mermaid
flowchart TD
    A[index.html - Initialize button] --> B[install.php]
    B --> C[Create DB nisa_off]
    C --> D[Create tables]
    D --> E[generate_data.php -> seed.sql]
    E --> F[Execute INSERT statements]
    F --> G[login.html]

    G --> H[login.php POST]
    H -->|valid credentials| I[feed.php?user_id=X]
    H -->|invalid| G

    I --> J[watch.php?user_id&video_id]
    I --> K[channel.php?user_id&channel_id]
    I --> L[sql.php?user_id]

    K -->|Subscribe| M[INSERT subscriptions]
    K -->|Unsubscribe| N[DELETE subscriptions]
    M --> K
    N --> K

    J --> O[UPDATE view_count + 1]
    O --> P[SELECT video + SQL CASE badge]
    P --> Q[SELECT comments self-join thread]
    J -->|Post comment| R[INSERT comment parent NULL]
    R --> J

    L -->|SELECT| S[Show HTML table max 10 rows]
    L -->|INSERT/UPDATE/DELETE| T[Show affected rows]
    L -->|error| U[Show SQL error]
```

## Page Responsibilities

| Step | Page | Action |
|---|---|---|
| 1 | index.html | User starts installation |
| 2 | install.php | Schema + seed data |
| 3 | login.html / login.php | Authentication |
| 4 | feed.php | Subscription feed + top channels + profile |
| 5 | channel.php | Subscribe/unsubscribe + channel videos |
| 6 | watch.php | View count, badge, comments |
| 7 | sql.php | Ad-hoc SQL execution |

## user_id Propagation Rule

After login, every internal link and form action appends `user_id` so the current session user is preserved across pages.
