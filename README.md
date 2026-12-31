# Czat z dokumentami PDF

Aplikacja odpowiada po polsku na pytania o treść wgranych plików PDF i podaje źródła.
Model językowy (Bielik) działa lokalnie w Ollamie.

Backend: Symfony, Postgres z pgvector, Redis. Frontend: React (katalog `client/`).

## Wymagania

- Docker z Docker Compose
- Node.js z Yarn (`corepack enable`)
- ok. 6 GB miejsca na modele

## Uruchomienie

```bash
# 1. Frontend: pliki trafiają do public/app
(cd client && yarn install && yarn build)

# 2. Kontenery
docker compose up -d --build

# 3. Modele (tylko za pierwszym razem)
docker compose exec ollama ollama pull SpeakLeash/bielik-4.5b-v3.0-instruct:Q8_0
docker compose exec ollama ollama pull embeddinggemma-2:270m

# 4. Baza i konto (polecenie zapyta o hasło)
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console app:user:create twoj@email ROLE_EDITOR
```

Aplikacja działa pod adresem http://localhost:8088.

Role: `ROLE_READER` zadaje pytania, `ROLE_EDITOR` także wgrywa, usuwa i ponownie indeksuje dokumenty.

Plik `.env` nie jest potrzebny: zmienne dla kontenerów są w `compose.yaml`.

## Szybciej na Macu z procesorem Apple

Kontenery nie mają dostępu do GPU Maca, dlatego Ollama uruchomiona poza Dockerem odpowiada ok. 2,5 raza szybciej.

1. Zainstaluj i włącz [Ollamę](https://ollama.com), a potem pobierz oba modele z kroku 3 poleceniem `ollama pull`.
2. Utwórz plik `compose.override.yaml` (Git go ignoruje):

   ```yaml
   x-ollama: &ollama
     environment:
       OLLAMA_ENDPOINT: http://host.docker.internal:11434

   services:
     app: *ollama
     worker: *ollama
     ollama:
       profiles: [docker-ollama]
   ```

3. Uruchom `docker compose stop ollama`, `docker compose up -d` i `docker compose restart nginx`.
4. Zindeksuj ponownie wcześniej wgrane dokumenty, bo Ollama na Macu pobiera inny wariant modelu embeddingów.

## Praca nad projektem

```bash
# Frontend z odświeżaniem na żywo: http://localhost:3000/app/
cd client && yarn dev

# Po zmianie kodu indeksowania
docker compose restart worker

# Testy jednostkowe i testy frontendu
docker compose exec app php bin/phpunit
(cd client && yarn test)

# Testy integracyjne: osobna baza, pierwsze polecenie tylko raz i po nowych migracjach
docker compose -p php-rag-test run --rm -e APP_ENV=test app sh -c 'php bin/console doctrine:database:create --if-not-exists -n && php bin/console doctrine:migrations:migrate -n'
docker compose -p php-rag-test run --rm app php bin/phpunit --testsuite integration

# Czasy odpowiedzi i tokeny z ostatnich 7 dni
docker compose exec app php bin/console app:chat:stats

# Ocena jakości odpowiedzi: najpierw wgraj pliki z evaluation/documents
docker compose exec app php bin/console app:chat:evaluate
```
