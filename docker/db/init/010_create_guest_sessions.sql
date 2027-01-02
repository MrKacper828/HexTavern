CREATE TABLE IF NOT EXISTS guest_sessions (
    id BIGSERIAL PRIMARY KEY,
    campaign_id BIGINT NOT NULL REFERENCES campaigns(id) ON DELETE CASCADE,
    character_id BIGINT REFERENCES characters(id) ON DELETE SET NULL,
    session_token_hash CHAR(64) NOT NULL UNIQUE,
    guest_name VARCHAR(50) NOT NULL,
    joined_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    kicked_at TIMESTAMPTZ,
    left_at TIMESTAMPTZ
);

CREATE INDEX IF NOT EXISTS idx_guest_sessions_campaign_active
    ON guest_sessions (campaign_id, last_seen_at DESC)
    WHERE kicked_at IS NULL AND left_at IS NULL;
