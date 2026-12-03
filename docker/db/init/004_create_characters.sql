CREATE TABLE characters (
    id BIGSERIAL PRIMARY KEY,
    campaign_id BIGINT NOT NULL REFERENCES campaigns(id) ON DELETE CASCADE,
    player_name VARCHAR(80),
    name VARCHAR(120) NOT NULL,
    avatar_path VARCHAR(255),
    ancestry VARCHAR(80) NOT NULL DEFAULT '',
    level SMALLINT NOT NULL DEFAULT 1 CHECK (level BETWEEN 0 AND 20),
    size VARCHAR(30) NOT NULL DEFAULT '1',
    age VARCHAR(40) NOT NULL DEFAULT '',
    gender VARCHAR(40) NOT NULL DEFAULT '',
    build VARCHAR(80) NOT NULL DEFAULT '',
    religion VARCHAR(120) NOT NULL DEFAULT '',
    languages TEXT NOT NULL DEFAULT '',
    appearance TEXT NOT NULL DEFAULT '',
    personality TEXT NOT NULL DEFAULT '',
    background TEXT NOT NULL DEFAULT '',
    quirk TEXT NOT NULL DEFAULT '',
    professions TEXT NOT NULL DEFAULT '',
    racial_talents TEXT NOT NULL DEFAULT '',
    private_notes TEXT NOT NULL DEFAULT '',
    strength SMALLINT NOT NULL DEFAULT 10 CHECK (strength BETWEEN 1 AND 30),
    agility SMALLINT NOT NULL DEFAULT 10 CHECK (agility BETWEEN 1 AND 30),
    intellect SMALLINT NOT NULL DEFAULT 10 CHECK (intellect BETWEEN 1 AND 30),
    will SMALLINT NOT NULL DEFAULT 10 CHECK (will BETWEEN 1 AND 30),
    hp_current INTEGER NOT NULL DEFAULT 10 CHECK (hp_current >= 0),
    hp_max INTEGER NOT NULL DEFAULT 10 CHECK (hp_max >= 1),
    healing_rate SMALLINT NOT NULL DEFAULT 2 CHECK (healing_rate >= 0),
    defense SMALLINT NOT NULL DEFAULT 10 CHECK (defense >= 0),
    speed SMALLINT NOT NULL DEFAULT 10 CHECK (speed >= 0),
    perception SMALLINT NOT NULL DEFAULT 10 CHECK (perception >= 0),
    power SMALLINT NOT NULL DEFAULT 0 CHECK (power >= 0),
    insanity SMALLINT NOT NULL DEFAULT 0 CHECK (insanity >= 0),
    corruption SMALLINT NOT NULL DEFAULT 0 CHECK (corruption >= 0),
    novice_path VARCHAR(80) NOT NULL DEFAULT '',
    novice_training TEXT NOT NULL DEFAULT '',
    novice_talents TEXT NOT NULL DEFAULT '',
    expert_path VARCHAR(80) NOT NULL DEFAULT '',
    expert_goal TEXT NOT NULL DEFAULT '',
    expert_story TEXT NOT NULL DEFAULT '',
    expert_talents TEXT NOT NULL DEFAULT '',
    master_path VARCHAR(80) NOT NULL DEFAULT '',
    master_quest TEXT NOT NULL DEFAULT '',
    master_story TEXT NOT NULL DEFAULT '',
    master_talents TEXT NOT NULL DEFAULT '',
    armor_name VARCHAR(120) NOT NULL DEFAULT '',
    armor_defense VARCHAR(40) NOT NULL DEFAULT '',
    armor_properties TEXT NOT NULL DEFAULT '',
    shield_name VARCHAR(120) NOT NULL DEFAULT '',
    shield_properties TEXT NOT NULL DEFAULT '',
    wealth_tier VARCHAR(60) NOT NULL DEFAULT '',
    wealth_coins VARCHAR(120) NOT NULL DEFAULT '',
    gear TEXT NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_characters_campaign_id ON characters(campaign_id);
CREATE INDEX idx_characters_campaign_player ON characters(campaign_id, LOWER(player_name));

CREATE TABLE character_weapons (
    id BIGSERIAL PRIMARY KEY,
    character_id BIGINT NOT NULL REFERENCES characters(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    grip VARCHAR(60) NOT NULL DEFAULT '',
    damage VARCHAR(60) NOT NULL DEFAULT '',
    attack_bonus VARCHAR(30) NOT NULL DEFAULT '',
    properties TEXT NOT NULL DEFAULT '',
    sort_order SMALLINT NOT NULL DEFAULT 0
);

CREATE INDEX idx_character_weapons_character_id ON character_weapons(character_id, sort_order, id);

CREATE TABLE character_features (
    id BIGSERIAL PRIMARY KEY,
    character_id BIGINT NOT NULL REFERENCES characters(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    uses_current SMALLINT NOT NULL DEFAULT 0 CHECK (uses_current >= 0),
    uses_max SMALLINT NOT NULL DEFAULT 0 CHECK (uses_max >= 0),
    sort_order SMALLINT NOT NULL DEFAULT 0,
    CHECK (uses_current <= uses_max)
);

CREATE INDEX idx_character_features_character_id ON character_features(character_id, sort_order, id);

CREATE TABLE character_spells (
    id BIGSERIAL PRIMARY KEY,
    character_id BIGINT NOT NULL REFERENCES characters(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    tradition VARCHAR(80) NOT NULL DEFAULT '',
    spell_type VARCHAR(40) NOT NULL DEFAULT '',
    spell_rank SMALLINT NOT NULL DEFAULT 0 CHECK (spell_rank BETWEEN 0 AND 10),
    uses_current SMALLINT NOT NULL DEFAULT 0 CHECK (uses_current >= 0),
    uses_max SMALLINT NOT NULL DEFAULT 0 CHECK (uses_max >= 0),
    requirements TEXT NOT NULL DEFAULT '',
    target_area VARCHAR(120) NOT NULL DEFAULT '',
    duration VARCHAR(80) NOT NULL DEFAULT '',
    description TEXT NOT NULL DEFAULT '',
    sort_order SMALLINT NOT NULL DEFAULT 0,
    CHECK (uses_current <= uses_max)
);

CREATE INDEX idx_character_spells_character_id ON character_spells(character_id, sort_order, id);
