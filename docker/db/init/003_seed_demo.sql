-- Demo user accounts (development/testing only):
--   dm.eldric    | eldric@example.com | TavernDM123!    | role: dm
--   dm.lyra      | lyra@example.com   | TavernDM123!    | role: dm
--   admin.tavern | admin@example.com  | TavernAdmin123! | role: admin

INSERT INTO users (username, email, password_hash, role)
VALUES
    ('dm.eldric', 'eldric@example.com', '$2y$10$0izPYyjiHDoNwvfx8EH.9OaOOpMYeXDF.yyETtVNIoyjPsoEU9Hwy', 'dm'),
    ('dm.lyra', 'lyra@example.com', '$2y$10$TVQz2BpBinfj7YZHLk3FlOYs.xBm/YyuvAAjXWYAGr.zuttMkdGJa', 'dm'),
    ('admin.tavern', 'admin@example.com', '$2y$10$N1IKEfhzJgm89neGHR/GiuOUEDB9DcQVBIWKTt8YuaU3HInl/FIDq', 'admin');

INSERT INTO campaigns (dm_id, name, description, room_code, last_played_at)
VALUES
    (
        (SELECT id FROM users WHERE email = 'eldric@example.com'),
        'Klątwa Mglistej Twierdzy',
        'Kampania dark fantasy skupiona na eksploracji ruin i intrygach w przygranicznym księstwie.',
        'HEX-101',
        '2026-11-24 20:00:00+01'
    ),
    (
        (SELECT id FROM users WHERE email = 'lyra@example.com'),
        'Kroniki Żelaznego Wybrzeża',
        'Morska wyprawa drużyny najemników w poszukiwaniu zaginionych artefaktów.',
        'HEX-202',
        '2026-11-20 19:30:00+01'
    ),
    (
        (SELECT id FROM users WHERE email = 'eldric@example.com'),
        'Cień nad Karczmą',
        'Krótka kampania wprowadzająca dla początkującej drużyny poszukiwaczy przygód.',
        'HEX-303',
        NULL
    );
