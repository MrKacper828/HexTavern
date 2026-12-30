CREATE TABLE IF NOT EXISTS dice_rolls (
    id BIGSERIAL PRIMARY KEY,
    campaign_id BIGINT NOT NULL REFERENCES campaigns(id) ON DELETE CASCADE,
    roller_name VARCHAR(120) NOT NULL,
    formula VARCHAR(255) NOT NULL,
    groups_json JSONB NOT NULL,
    modifier INTEGER NOT NULL DEFAULT 0,
    total INTEGER NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_dice_rolls_campaign_created
    ON dice_rolls (campaign_id, created_at DESC, id DESC);

CREATE TABLE IF NOT EXISTS dm_notes (
    id BIGSERIAL PRIMARY KEY,
    campaign_id BIGINT NOT NULL REFERENCES campaigns(id) ON DELETE CASCADE,
    tab_key VARCHAR(32) NOT NULL
        CHECK (tab_key IN ('story', 'encounters', 'loot', 'notes')),
    content TEXT NOT NULL DEFAULT '',
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT dm_notes_campaign_tab_unique UNIQUE (campaign_id, tab_key)
);

CREATE INDEX IF NOT EXISTS idx_dm_notes_campaign_id
    ON dm_notes (campaign_id);

CREATE OR REPLACE FUNCTION update_campaign_last_played_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE campaigns
    SET last_played_at = CURRENT_TIMESTAMP
    WHERE id = NEW.campaign_id
      AND (
          last_played_at IS NULL
          OR (last_played_at AT TIME ZONE 'UTC')::date < (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date
      );

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_dice_rolls_update_last_played ON dice_rolls;

CREATE TRIGGER trg_dice_rolls_update_last_played
AFTER INSERT ON dice_rolls
FOR EACH ROW
EXECUTE FUNCTION update_campaign_last_played_at();
