-- Guised Up PostgreSQL challenge queries.
--
-- Time windows are rolling windows evaluated from CURRENT_TIMESTAMP. Because the
-- schema uses timestamp with time zone, PostgreSQL compares every boundary as an
-- absolute instant. Boundary timestamps are included with >=.

-- D1: Top 10 users by interactions performed during the last seven days.
-- Every stored view, reply, or reaction event counts as one interaction.
SELECT
    u.id AS user_id,
    u.name,
    u.username,
    u.email,
    COUNT(*) AS total_interactions
FROM interactions AS i
INNER JOIN users AS u
    ON u.id = i.user_id
WHERE i.created_at >= CURRENT_TIMESTAMP - INTERVAL '7 days'
GROUP BY
    u.id,
    u.name,
    u.username,
    u.email
ORDER BY
    total_interactions DESC,
    u.id ASC
LIMIT 10;

-- D2: Posts from the authors with whom :user_id interacts most.
-- Interaction frequency uses all recorded events by the given user. Only the
-- returned posts are time-limited. Self-interactions are excluded because they
-- do not represent viewer-to-author relationship depth in this project.
WITH requested_user AS (
    SELECT CAST(:user_id AS bigint) AS id
),
author_interaction_counts AS (
    SELECT
        interacted_post.author_id,
        COUNT(*) AS interaction_frequency
    FROM interactions AS i
    INNER JOIN posts AS interacted_post
        ON interacted_post.id = i.post_id
    CROSS JOIN requested_user
    WHERE i.user_id = requested_user.id
      AND interacted_post.author_id <> requested_user.id
    GROUP BY interacted_post.author_id
)
SELECT
    p.id AS post_id,
    p.author_id,
    p.text,
    p.image_url,
    p.created_at,
    author_interaction_counts.interaction_frequency
FROM author_interaction_counts
INNER JOIN posts AS p
    ON p.author_id = author_interaction_counts.author_id
WHERE p.created_at >= CURRENT_TIMESTAMP - INTERVAL '30 days'
ORDER BY
    author_interaction_counts.interaction_frequency DESC,
    p.created_at DESC,
    p.id DESC;

-- D3: Posts with strictly more than 100 views and no reactions.
-- Replies do not affect either condition.
SELECT
    p.id AS post_id,
    p.author_id,
    COUNT(i.id) FILTER (WHERE i.type = 'view') AS view_count,
    p.created_at
FROM posts AS p
LEFT JOIN interactions AS i
    ON i.post_id = p.id
GROUP BY
    p.id,
    p.author_id,
    p.created_at
HAVING COUNT(i.id) FILTER (WHERE i.type = 'view') > 100
   AND COUNT(i.id) FILTER (WHERE i.type = 'reaction') = 0
ORDER BY
    view_count DESC,
    p.created_at DESC,
    p.id DESC;

-- D4: Potential spam signal: users who created strictly more than 20 posts
-- during the rolling last 24 hours.
SELECT
    u.email,
    COUNT(*) AS post_count
FROM posts AS p
INNER JOIN users AS u
    ON u.id = p.author_id
WHERE p.created_at >= CURRENT_TIMESTAMP - INTERVAL '24 hours'
GROUP BY
    u.id,
    u.email
HAVING COUNT(*) > 20
ORDER BY
    post_count DESC,
    u.email ASC;

-- Recommended supporting indexes
--
-- Existing migrations already provide useful indexes beginning with
-- interactions(user_id), interactions(post_id), posts(author_id), and
-- posts(created_at). For large tables, EXPLAIN (ANALYZE, BUFFERS) should be used
-- before adding the following complementary time-first indexes:
--
-- CREATE INDEX interactions_created_at_user_id_index
--     ON interactions (created_at, user_id);
--
-- CREATE INDEX posts_created_at_author_id_index
--     ON posts (created_at, author_id);
--
-- The first supports D1's global seven-day scan; the second supports D4's
-- global 24-hour scan and grouping by author. D2 and D3 are already supported
-- by the existing (user_id, post_id, created_at), (author_id, created_at), and
-- (post_id, type, created_at) indexes.
