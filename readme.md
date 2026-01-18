# PokeCritics

PokeCritics est une application web permettant aux utilisateurs de consulter des Pokémon et de leur attribuer des reviews (notes et commentaires).
Un système de validation est mis en place afin que seuls les Pokémon approuvés soient visibles et notables par les utilisateurs.

---


## Sommaire

- [Accès au projet](#accès-au-projet)
- [Dépôts GitLab](#dépôts-gitlab)
- [Équipe et investissement](#équipe-et-investissement)
- [Peupler la base de données](#peupler-la-base-de-données)
  - [Comptes de test](#comptes-de-test)
- [Thème du projet](#thème-du-projet)
- [Routes API](#routes-api)
  - [Auth](#apiauth)
  - [User](#user)
  - [Pokemon](#pokemon)
  - [Review](#review)
  - [Favorite](#Favorite)
- [Tests](#tests)

---

## Accès au projet

API  
https://webinfo.iutmontp.univ-montp2.fr/~canoc/pokecritics_api/public/api/

Front-end  
https://webinfo.iutmontp.univ-montp2.fr/~canoc/Pokecritics_front/dist/

---

## Dépôts GitLab

Back-end (API)  
https://gitlabinfo.iutmontp.univ-montp2.fr/ji-babyfoot/pokecritics_api

Front-end  
https://gitlabinfo.iutmontp.univ-montp2.fr/ji-babyfoot/Pokecritics_front

---

## Équipe et investissement

Dans cette période de fin de semestre chargé en travail, nous avons fais attention à bien répartir les taches.
Nous estimons un investissement equivalent pour tout les membres.

Cano Corentin :  25 %
De-Boisseson Théodore : 25%  
Di-Pasquale Matteo :  25%
Sombe Kilyan : 25%

---

## Peupler la base de données

Pour initialiser la base de données en environnement de développement, utiliser le script
`insertInitialValue.sql` situé à la racine du projet.

Ce script crée :

- 4 Pokémon :
    - Pikachu
    - Bulbizarre
    - Salamèche
    - Carapuce (non validé)
- 3 utilisateurs :
    - deux utilisateurs standards
    - un administrateur
- 3 reviews :
    - deux sur Pikachu
    - une sur Bulbizarre

L'administrateur a comme Pokemon favoris Pikachu et Salamèche.

### Comptes de test

Utilisateur  
login : userLambda  
mot de passe : 1UserPass

Utilisateur  
login : user2  
mot de passe : 2UserPass

Administrateur  
login : admin  
mot de passe : 1AdminPass

---

## Thème du projet

Le projet est basé sur l’univers des Pokémon.

Chaque Pokémon possède :
- un nom
- une image
- un identifiant officiel Pokémon (différent de l’identifiant interne utilisé en base de données)
- un nombre de points de vie (HP)
- une liste de types (Normal, Feu, Plante, etc.)
- un état de validation

Les reviews des utilisateurs sont composées de :
- une note comprise entre 1 et 5
- un message expliquant la note attribuée
- une date de publication attribuée automatiquement

---

## Routes API

### /api/auth

GET  
Permet de se connecter en envoyant un login et un mot de passe.

---



## User

Les routes suivantes permettent de gérer les utilisateurs de l’application.

---

### GET /api/users

Récupère la liste des utilisateurs.

Autorisation :
- Aucune (accès public)

---

### GET /api/users/{id}

Récupère les informations d’un utilisateur spécifique.

Autorisation :
- Aucune (accès public)

---

### POST /api/users

Crée un nouvel utilisateur (inscription).

Données à fournir :
- login
- plainPassword
- emailAddress

Autorisation :
- Aucune (accès public)

---

### PATCH /api/users/{id}

Met à jour partiellement les informations d’un utilisateur.

Données à fournir selon le cas :
- emailAddress (modification de l’email)
- plainPassword (nouveau mot de passe)
- currentPlainPassword (mot de passe actuel, requis pour changer le mot de passe)

Autorisation :
- Être connecté
- Être l’utilisateur correspondant à `{id}`

---

### DELETE /api/users/{id}

Supprime un utilisateur.

Autorisation :
- Être connecté
- Être l’utilisateur correspondant à `{id}` ou être administrateur



## Pokemon

Les routes suivantes permettent de consulter, créer, modifier et supprimer des Pokémon.

---

### GET /api/pokemons

Récupère la liste des Pokémon validés.

Autorisation :
- Aucune (accès public)

---

### GET /api/pokemons/{id}

Récupère les informations d’un Pokémon.

Autorisation :
- Aucune (accès public)

---

### GET /api/pokemons/pending

Récupère la liste des Pokémon en attente de validation.

Autorisation :
- Être administrateur

---

### POST /api/pokemons

Crée un nouveau Pokémon.

Données à fournir :
- name
- officialPokemonId
- hp
- types (liste de types)

Autorisation :
- Être connecté

Remarque :
- Le Pokémon créé n’est pas validé par défaut sauf si l'utilisateur connecté est admin.

---

### PATCH /api/pokemons/{id}

Met à jour partiellement un Pokémon.

Données à fournir (selon le cas) :
- name
- officialPokemonId
- hp
- types
- validated

Autorisation :
- Être connecté
- Être administrateur

---

### DELETE /api/pokemons/{id}

Supprime un Pokémon.

Autorisation :
- Être connecté
- Être administrateur



## Review

Les reviews permettent aux utilisateurs de noter et commenter des Pokémon validés.

Règles générales :
- Un utilisateur ne peut laisser qu’une seule review par Pokémon.
- Les reviews ne sont autorisées que sur des Pokémon validés.

---

### GET /api/reviews/{id}

Récupère une review par identifiant.

Autorisation :
- Aucune (accès public)

---

### GET /api/users/{idUser}/reviews

Récupère toutes les reviews laissées par un utilisateur trié de la plus récente à la plus ancienne.

Autorisation :
- Aucune (accès public)

---

### GET /api/pokemons/{idPokemon}/reviews

Récupère toutes les reviews associées à un Pokémon trié de la plus récente à la plus ancienne.

Autorisation :
- Aucune (accès public)

---

### GET /api/me/pokemons/{idPokemon}/reviews

Récupère la review de l’utilisateur connecté pour un Pokémon donné.

Autorisation :
- Être connecté

---

### GET /api/me/favorites/reviews

Récupère les reviews associées aux Pokémon favoris de l’utilisateur connecté triée de la plus récente à la plus ancienne.

Autorisation :
- Être connecté

---

### POST /api/reviews

Crée une nouvelle review pour un Pokémon.

Données à fournir :
- reviewer (utilisateur)
- subject (Pokémon)
- score (valeur entre 0 et 5)
- message

Autorisation :
- Être connecté
- Le Pokémon doit être validé
- L’utilisateur ne doit pas déjà avoir posté une review pour ce Pokémon

---

### PATCH /api/reviews/{id}

Met à jour une review existante.

Données à fournir (selon le cas) :
- score
- message

Autorisation :
- Être connecté
- Être l’auteur de la review

---

### DELETE /api/reviews/{id}

Supprime une review.

Autorisation :
- Être connecté
- Être l’auteur de la review ou être administrateur


## Favorite

Les favoris permettent à un utilisateur de marquer des Pokémon comme favoris pour suivre l'évolution de ses reviews.

---

### GET /api/users/{idUser}/favorites

Récupère la liste des favoris d’un utilisateur.

Autorisation :
- Aucune (accès public)

---

### GET /api/users/{idUser}/favorites-pokemon

Récupère la liste des Pokémon marqués comme favoris par un utilisateur.

Autorisation :
- Aucune (accès public)

---

### GET /api/me/pokemons/{idPokemon}/favorites

Récupère le favori de l’utilisateur connecté pour un Pokémon donné (s’il existe).

Autorisation :
- Être connecté

---

### POST /api/favorites

Ajoute un Pokémon aux favoris de l’utilisateur connecté.

Données à fournir :
- user
- pokemon

Autorisation :
- Être connecté

---

### DELETE /api/favorites/{id}

Supprime un favori.

Autorisation :
- Être connecté
- Être le propriétaire du favori ou être administrateur



## Tests

Des tests unitaires ont été initialement mis en place au début du projet.  
Cependant, des problématiques de configuration ont rendu leur maintien et leur évolution trop coûteux en temps par rapport au planning global du semestre. Nous avons donc fait le choix de ne pas les faire évoluer en parallèle des nouvelles fonctionnalités.

La majorité des tests a ainsi été réalisée **manuellement**, notamment à l’aide de :
- Postman et de l’interface fournie par API Platform pour tester l’API,
- l’application front‑end pour les tests d’intégration et de validation des fonctionnalités.

Cette approche nous a permis de vérifier le bon fonctionnement des principales fonctionnalités tout en respectant les contraintes de temps du projet.
