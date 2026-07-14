# Nisa Of - Relational Diagram (MiniTube)

> Export to PDF as `NisaOf_Relational.pdf`

Database name: **nisa_off**

## Relational Schema

```
users(user_id, username, password, user_image, full_name, email, country, joined_on, bio)
    PK: user_id
    UNIQUE: username

channels(channel_id, owner_id, channel_image, name, description, created_on, category)
    PK: channel_id
    FK: owner_id → users(user_id)
    UNIQUE: owner_id

videos(video_id, channel_id, title, description, url, duration_seconds, uploaded_at, view_count, like_count)
    PK: video_id
    FK: channel_id → channels(channel_id)

subscriptions(subscription_id, subscriber_id, channel_id, subscribed_at)
    PK: subscription_id
    FK: subscriber_id → users(user_id)
    FK: channel_id → channels(channel_id)
    UNIQUE: (subscriber_id, channel_id)

comments(comment_id, video_id, user_id, parent_comment_id, body, posted_at)
    PK: comment_id
    FK: video_id → videos(video_id)
    FK: user_id → users(user_id)
    FK: parent_comment_id → comments(comment_id)
```

## Referential Integrity

| Child table | Foreign key | Parent | On delete |
|---|---|---|---|
| channels | owner_id | users.user_id | CASCADE |
| videos | channel_id | channels.channel_id | CASCADE |
| subscriptions | subscriber_id | users.user_id | CASCADE |
| subscriptions | channel_id | channels.channel_id | CASCADE |
| comments | video_id | videos.video_id | CASCADE |
| comments | user_id | users.user_id | CASCADE |
| comments | parent_comment_id | comments.comment_id | CASCADE |

## Relational Diagram (Mermaid)

```mermaid
flowchart TB
    users[(users)]
    channels[(channels)]
    videos[(videos)]
    subscriptions[(subscriptions)]
    comments[(comments)]

    users -->|owner_id| channels
    channels -->|channel_id| videos
    users -->|subscriber_id| subscriptions
    channels -->|channel_id| subscriptions
    videos -->|video_id| comments
    users -->|user_id| comments
    comments -->|parent_comment_id| comments
```

## Normalization Notes

- All tables are in **3NF**: non-key attributes depend only on the primary key.
- M:N subscription is decomposed into `subscriptions`.
- Comment threading uses a nullable FK instead of duplicating comment rows.
