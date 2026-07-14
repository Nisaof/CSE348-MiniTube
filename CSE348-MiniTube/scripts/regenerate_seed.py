#!/usr/bin/env python3
"""Regenerate seed.sql (same rules as generate_data.php). Nisa Of - CSE348 MiniTube"""

import random
import re
from datetime import date, datetime, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
DATA = ROOT / "data"

USER_COUNT = 100
CHANNEL_COUNT = 50
VIDEO_COUNT = 200
SUBSCRIPTION_COUNT = 120
COMMENT_COUNT = 150
REPLY_COUNT = 25

TR_MAP = str.maketrans(
    "çğıöşüÇĞİÖŞÜ",
    "cgiosuCGIOSU",
)


def read_lines(path: Path) -> list[str]:
    return [line.strip() for line in path.read_text(encoding="utf-8").splitlines() if line.strip()]


def pick(items: list[str], index: int) -> str:
    return items[index % len(items)]


def sql_quote(value) -> str:
    if value is None:
        return "NULL"
    return "'" + str(value).replace("'", "''") + "'"


def username_from_first(first: str, user_id: int) -> str:
    ascii_first = first.translate(TR_MAP)
    username = re.sub(r"[^a-z0-9]", "", ascii_first.lower())
    if not username:
        username = "user"
    return f"{username}{user_id}"


def random_date(year_start: int, year_end: int) -> str:
    start = date(year_start, 1, 1)
    end = date(year_end, 12, 31)
    return str(start + timedelta(days=random.randint(0, (end - start).days)))


def random_datetime(days_back_max: int = 800) -> str:
    ts = datetime.now() - timedelta(seconds=random.randint(0, days_back_max * 86400))
    return ts.strftime("%Y-%m-%d %H:%M:%S")


def main() -> None:
    first_names = read_lines(DATA / "first_names.txt")
    last_names = read_lines(DATA / "last_names.txt")
    countries = read_lines(DATA / "countries.txt")
    categories = read_lines(DATA / "categories.txt")
    prefixes = read_lines(DATA / "channel_prefixes.txt")
    titles = read_lines(DATA / "video_titles.txt")
    bodies = read_lines(DATA / "comment_bodies.txt")
    youtube_urls = read_lines(DATA / "youtube_urls.txt")

    lines = [
        "-- Nisa Of - MiniTube seed data",
        "SET NAMES utf8mb4;",
        "",
    ]

    for i in range(1, USER_COUNT + 1):
        first = pick(first_names, i - 1)
        last = pick(last_names, (i - 1) * 3)
        username = username_from_first(first, i)
        password = f"pass{i}"
        full_name = f"{first} {last}"
        country = pick(countries, i * 2)
        lines.append(
            "INSERT INTO users (user_id, username, password, user_image, full_name, email, country, joined_on, bio) VALUES ("
            f"{i}, {sql_quote(username)}, {sql_quote(password)}, {sql_quote(f'https://i.pravatar.cc/150?u=user{i}')}, "
            f"{sql_quote(full_name)}, {sql_quote(username + '@minitube.edu')}, {sql_quote(country)}, "
            f"{sql_quote(random_date(2018, 2025))}, {sql_quote(f'MiniTube member #{i} from {country}.')});"
        )

    lines.append("")

    for i in range(1, CHANNEL_COUNT + 1):
        name = f"{pick(prefixes, i)} {pick(categories, i * 5)}"
        description = None if i % 7 == 0 else f"Channel about {name.lower()} content."
        lines.append(
            "INSERT INTO channels (channel_id, owner_id, channel_image, name, description, created_on, category) VALUES ("
            f"{i}, {i}, {sql_quote(f'https://picsum.photos/seed/channel{i}/200/200')}, {sql_quote(name)}, "
            f"{sql_quote(description) if description else 'NULL'}, {sql_quote(random_date(2019, 2025))}, "
            f"{sql_quote(pick(categories, i))});"
        )

    lines.append("")

    for i in range(1, VIDEO_COUNT + 1):
        channel_id = ((i - 1) % CHANNEL_COUNT) + 1
        views = random.randint(10, 5000)
        lines.append(
            "INSERT INTO videos (video_id, channel_id, title, description, url, duration_seconds, uploaded_at, view_count, like_count) VALUES ("
            f"{i}, {channel_id}, {sql_quote(pick(titles, i) + f' #{i}')}, "
            f"{sql_quote(f'Description for video {i} on channel {channel_id}.')}, "
            f"{sql_quote(pick(youtube_urls, i))}, {random.randint(45, 3600)}, "
            f"{sql_quote(random_datetime(500))}, {views}, {random.randint(0, int(views * 0.2))});"
        )

    lines.append("")

    subscription_pairs: set[str] = set()
    for i in range(1, SUBSCRIPTION_COUNT + 1):
        while True:
            subscriber_id = random.randint(1, USER_COUNT)
            channel_id = random.randint(1, CHANNEL_COUNT)
            key = f"{subscriber_id}-{channel_id}"
            if key not in subscription_pairs and subscriber_id != channel_id:
                break
        subscription_pairs.add(key)
        lines.append(
            "INSERT INTO subscriptions (subscription_id, subscriber_id, channel_id, subscribed_at) VALUES ("
            f"{i}, {subscriber_id}, {channel_id}, {sql_quote(random_datetime(600))});"
        )

    lines.append("")

    top_level_ids: list[int] = []
    for i in range(1, COMMENT_COUNT + 1):
        parent_id = None
        if i > COMMENT_COUNT - REPLY_COUNT:
            parent_id = random.choice(top_level_ids)
        else:
            top_level_ids.append(i)
        lines.append(
            "INSERT INTO comments (comment_id, video_id, user_id, parent_comment_id, body, posted_at) VALUES ("
            f"{i}, {random.randint(1, VIDEO_COUNT)}, {random.randint(1, USER_COUNT)}, "
            f"{parent_id if parent_id is not None else 'NULL'}, {sql_quote(pick(bodies, i))}, "
            f"{sql_quote(random_datetime(400))});"
        )

    seed_path = ROOT / "seed.sql"
    seed_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"Wrote {seed_path} ({len(lines)} lines)")


if __name__ == "__main__":
    main()
