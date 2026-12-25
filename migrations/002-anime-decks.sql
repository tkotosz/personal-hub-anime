-- The decks made from a list of anime (a video's, an article's): MyAnimeList's numbers only, in the list's order.
CREATE TABLE anime_deck (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name TEXT NOT NULL,
    source TEXT,
    made_at TIMESTAMPTZ NOT NULL
);

-- `decided`: planned or passed on. A deck with nothing left to decide is no longer listed.
CREATE TABLE anime_deck_card (
    deck_id UUID NOT NULL REFERENCES anime_deck (id) ON DELETE CASCADE,
    mal_id INTEGER NOT NULL,
    position INTEGER NOT NULL,
    decided BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (deck_id, mal_id)
);

CREATE INDEX anime_deck_card_anime ON anime_deck_card (mal_id);
