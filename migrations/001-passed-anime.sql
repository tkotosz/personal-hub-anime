-- The anime the owner is not interested in: MyAnimeList's number only, so that a season's deck leaves them out.
CREATE TABLE passed_anime (
    mal_id INTEGER PRIMARY KEY,
    passed_at TIMESTAMPTZ NOT NULL
);
