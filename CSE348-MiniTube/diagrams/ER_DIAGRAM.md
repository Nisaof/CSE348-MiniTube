# Nisa Of - ER Diagram (MiniTube)

> Export this file to PDF as `NisaOf_ER.pdf` before submission.

## Entities and Attributes

### USERS
- user_id (PK)
- username
- password
- user_image (URL)
- full_name
- email
- country
- joined_on
- bio

### CHANNELS
- channel_id (PK)
- owner_id (FK → USERS, UNIQUE)
- channel_image (URL)
- name
- description
- created_on
- category

### VIDEOS
- video_id (PK)
- channel_id (FK → CHANNELS)
- title
- description
- url
- duration_seconds
- uploaded_at
- view_count
- like_count

### SUBSCRIPTIONS
- subscription_id (PK)
- subscriber_id (FK → USERS)
- channel_id (FK → CHANNELS)
- subscribed_at

### COMMENTS
- comment_id (PK)
- video_id (FK → VIDEOS)
- user_id (FK → USERS)
- parent_comment_id (FK → COMMENTS, nullable)
- body
- posted_at

## Relationships and Cardinalities

| Relationship | Cardinality | Business rule |
|---|---|---|
| USERS — owns — CHANNELS | **1 : 0..1** | Each user may own at most one channel; each channel has exactly one owner. |
| CHANNELS — contains — VIDEOS | **1 : N** | One channel publishes many videos; each video belongs to exactly one channel. |
| USERS — subscribes — CHANNELS (via SUBSCRIPTIONS) | **M : N** | A user can subscribe to many channels; a channel can have many subscribers. Resolved by SUBSCRIPTIONS. |
| VIDEOS — has — COMMENTS | **1 : N** | One video has many comments; each comment belongs to one video. |
| USERS — writes — COMMENTS | **1 : N** | One user writes many comments; each comment has one author. |
| COMMENTS — replies to — COMMENTS | **1 : N** | A top-level comment may have many replies; each reply has at most one parent. |

## ER Diagram (Mermaid)

```mermaid
erDiagram
    USERS ||--o| CHANNELS : owns
    CHANNELS ||--o{ VIDEOS : contains
    USERS }o--o{ CHANNELS : subscribes
    USERS ||--o{ SUBSCRIPTIONS : makes
    CHANNELS ||--o{ SUBSCRIPTIONS : receives
    VIDEOS ||--o{ COMMENTS : has
    USERS ||--o{ COMMENTS : writes
    COMMENTS ||--o{ COMMENTS : replies_to

    USERS {
        int user_id PK
        string username
        string password
        string user_image
        string full_name
        string email
        string country
        date joined_on
        text bio
    }

    CHANNELS {
        int channel_id PK
        int owner_id FK
        string channel_image
        string name
        text description
        date created_on
        string category
    }

    VIDEOS {
        int video_id PK
        int channel_id FK
        string title
        text description
        string url
        int duration_seconds
        datetime uploaded_at
        int view_count
        int like_count
    }

    SUBSCRIPTIONS {
        int subscription_id PK
        int subscriber_id FK
        int channel_id FK
        datetime subscribed_at
    }

    COMMENTS {
        int comment_id PK
        int video_id FK
        int user_id FK
        int parent_comment_id FK
        text body
        datetime posted_at
    }
```

## Design Justification

1. **Separate SUBSCRIPTIONS table** implements the many-to-many relationship between users and channels with its own `subscribed_at` attribute.
2. **`owner_id` UNIQUE on CHANNELS** enforces the rule that a user may own at most one channel.
3. **Self-referencing `parent_comment_id`** models threaded comments without a separate REPLIES table.
4. **Online URLs** are stored for `user_image`, `channel_image`, and video `url` to keep submission size small.
