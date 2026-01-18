INSERT INTO `user` (id, login, roles, password, email_address) VALUES
-- 1UserPass
(1,'userLambda', '[]', '$2y$13$D.NuUgUp15AHpKbs49I1hux0Fg7y67i/rsiwZDEVwnChIGS8sf8zy', 'userLambda@example.com'),
-- 2UserPass
(2,'user2', '[]', '$2y$13$apC4VZ.bLWxswUnrmpIEV.GTBZxBKjlKAZXJzgsr6Ku8QY3Cgfqhu', 'user2@example.com'),
-- 1AdminPass
(3,'admin', '["ROLE_ADMIN"]', '$2y$13$WTrXzD1yykVEnBi8EHY4deIXtRnsgWDHX1t67Xis80Ur5wiPA5rbi', 'admin@example.com');


INSERT INTO `pokemon` (id, name, official_pokemon_id, image_url, hp, types, validated) VALUES
(1, 'Pikachu',    25, 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/25.png', 55, '["Electric"]',         1),
(2, 'Bulbizarre',  1, 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/1.png', 45, '["Grass","Poison"]',   1),
(3, 'Salamèche',   4, 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/4.png', 39, '["Fire"]',             1),
(4, 'Carapuce',    7, 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/7.png', 44, '["Water"]',            0);


INSERT INTO `review` (reviewer_id, subject_id, score, message, publication_date) VALUES
-- Pikachu
(1, 1, 5, 'Trop mignon et électrique !','2025-03-10 12:12:33'),
(3, 1, 4, 'Très efficace en vitesse', '2023-08-13 17:17:33'),
-- Bulbizarre
(2, 2, 3, 'Bon starter, un peu lent', '2025-11-2 23:50:33');


INSERT INTO `favorite` (user_id, pokemon_id) VALUES
(3,1),
(3,3);
