# SOGIPAS Backend API

API RESTful complète pour le système de gestion logistique SOGIPAS - une entreprise sénégalaise spécialisée dans le transport et la vente de marchandises.

## 🏗️ Architecture

Le backend suit une architecture DDD (Domain Driven Design) modulaire avec séparation claire des responsabilités :

```
app/
├── Domain/                    # Logique métier
│   ├── Clients/              # Gestion des clients
│   ├── Factures/             # Gestion des factures
│   ├── Stocks/               # Gestion des stocks
│   └── ...
├── Application/              # Services applicatifs
│   ├── Services/             # Services métier
│   └── DTOs/                 # Objets de transfert
├── Infrastructure/           # Couche d'infrastructure
│   ├── Events/               # Événements
│   └── Repositories/         # Repositories (extensible)
└── Interfaces/               # API Controllers
```

## 🚀 Technologies Utilisées

- **Laravel 12** - Framework PHP moderne
- **PostgreSQL** - Base de données (Neon Postgres recommandé)
- **Laravel Sanctum** - Authentification API
- **Swagger/OpenAPI** - Documentation API
- **Domain Driven Design** - Architecture métier
- **Repository Pattern** - Abstraction des données

## 📋 Prérequis

- PHP 8.3+
- Composer
- PostgreSQL (ou Neon Postgres)
- Node.js & npm (pour les assets)

## 🛠️ Installation

### 1. Cloner le repository

```bash
git clone <repository-url>
cd sogipas_backend
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configuration

Copier le fichier d'environnement :
```bash
cp .env.example .env
```

Configurer les variables d'environnement dans `.env` :
```env
APP_NAME=SOGIPAS
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

# Base de données (Neon Postgres)
DB_CONNECTION=pgsql
DB_HOST=your-neon-host.neon.tech
DB_PORT=5432
DB_DATABASE=your-database
DB_USERNAME=your-username
DB_PASSWORD=your-password

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost:3000
```

### 4. Générer la clé d'application

```bash
php artisan key:generate
```

### 5. Configuration base de données

#### Pour Neon Postgres :
```bash
# Exécuter le script SQL directement dans Neon
# Aller dans l'interface Neon > SQL Editor
# Copier-coller le contenu de database/create_tables.sql
```

#### Pour développement local (SQLite) :
```bash
# Changer dans .env : DB_CONNECTION=sqlite
php artisan migrate
php artisan db:seed
```

#### Après exécution du script SQL (Neon) :
```bash
# Les seeders utilisent firstOrCreate pour éviter les conflits
php artisan db:seed

# Générer la documentation Swagger
php artisan l5-swagger:generate

# Démarrer le serveur
php artisan serve
```

### URLs d'accès :
- **Application** : `http://localhost:8000`
- **Documentation Swagger** : `http://localhost:8000/api/documentation`
- **API JSON** : `http://localhost:8000/docs`

## 🔐 Comptes de Test

Après le seeding, les comptes suivants sont disponibles :

| Rôle | Email | Mot de passe |
|------|-------|-------------|
| Admin | admin@sogipas.com | admin123 |
| Gestionnaire | gestionnaire@sogipas.com | gestionnaire123 |
| Caissière | marie@sogipas.com | caissiere123 |

## 📚 API Documentation

### Accès à la documentation Swagger

Une fois l'application démarrée :
- **Swagger UI** : `http://localhost:8000/api/documentation`
- **Documentation JSON** : `http://localhost:8000/docs/api-docs.json`

### Authentification

Toutes les routes API (sauf login) nécessitent un token Bearer :

```bash
Authorization: Bearer <your-token>
```

### Endpoints Principaux

#### Authentification
- `POST /api/auth/login` - Connexion
- `POST /api/auth/logout` - Déconnexion
- `GET /api/auth/user` - Informations utilisateur

#### Clients
- `GET /api/clients` - Liste des clients
- `POST /api/clients` - Créer un client
- `GET /api/clients/{id}` - Détails client
- `PUT /api/clients/{id}` - Modifier client
- `DELETE /api/clients/{id}` - Supprimer client

#### Marchandises
- `GET /api/marchandises` - Liste des marchandises
- `POST /api/marchandises` - Ajouter marchandise
- `PUT /api/marchandises/{id}` - Modifier marchandise
- `DELETE /api/marchandises/{id}` - Supprimer marchandise

#### Factures
- `GET /api/factures` - Liste des factures
- `POST /api/factures` - Créer facture
- `GET /api/factures/{id}` - Détails facture
- `POST /api/factures/{id}/paiements` - Ajouter paiement

#### Dashboard
- `GET /api/dashboard` - Données du tableau de bord

## 🧪 Tests

### Exécuter les tests

```bash
# Tests unitaires
php artisan test --testsuite=Unit

# Tests fonctionnels
php artisan test --testsuite=Feature

# Tous les tests
php artisan test
```

### Structure des tests

```
tests/
├── Unit/                    # Tests unitaires
│   ├── Domain/             # Tests des services métier
│   └── Models/             # Tests des modèles
└── Feature/                # Tests fonctionnels
    ├── Api/                # Tests API
    └── Auth/               # Tests d'authentification
```

## 🚀 Déploiement

### Préparation pour la production

1. **Variables d'environnement** :
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.com
   ```

2. **Optimisation** :
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

3. **Base de données** :
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```

### Déploiement sur serveur

#### Avec Docker (recommandé)

```dockerfile
FROM php:8.3-fpm-alpine

# Installation des dépendances système
RUN apk add --no-cache postgresql-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Installation de Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copie du code
WORKDIR /var/www/html
COPY . .

# Installation des dépendances PHP
RUN composer install --optimize-autoloader --no-dev

# Permissions
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
```

#### Avec Forge/Laravel Vapor

L'application est compatible avec :
- **Laravel Forge** pour déploiement traditionnel
- **Laravel Vapor** pour serverless AWS

## 🔒 Sécurité

### Mesures implémentées

- **Authentification** : Laravel Sanctum avec tokens
- **Autorisation** : Permissions granulaires par rôle
- **Validation** : Validation stricte des entrées
- **Rate Limiting** : Limitation des requêtes API
- **CORS** : Configuration sécurisée
- **Logs** : Audit trail des actions importantes

### 🐘 Configuration Neon Postgres

#### Variables d'environnement (.env)
```env
DB_CONNECTION=pgsql
DB_HOST=ep-young-brook-adi3461k-pooler.c-2.us-east-1.aws.neon.tech
DB_PORT=5432
DB_DATABASE=neondb
DB_USERNAME=neondb_owner
DB_PASSWORD=npg_2BbwmuC9FkqJ
```

#### Création des tables
1. Aller dans [Neon Console](https://console.neon.tech)
2. Sélectionner votre projet
3. Aller dans **SQL Editor**
4. Copier-coller le contenu de `database/create_tables.sql`
5. Exécuter le script

#### Dépannage Neon
Si vous rencontrez des erreurs de transaction avec les migrations Laravel :
- Utiliser le script SQL direct au lieu des migrations Laravel
- Vérifier que SSL est activé (`sslmode=require`)
- S'assurer que les credentials sont corrects

### Bonnes pratiques

- Utilisation de prepared statements (Eloquent ORM)
- Validation des données côté serveur
- Hashing des mots de passe (bcrypt)
- Sanitisation des entrées utilisateur

## 📊 Monitoring & Logs

### Logs Laravel

Les logs sont stockés dans `storage/logs/laravel.log`

### Monitoring recommandé

- **Laravel Telescope** pour debugging
- **Laravel Horizon** pour les queues (si implémenté)
- **Sentry** pour error tracking
- **New Relic** pour performance monitoring

## 🔧 Maintenance

### Tâches programmées (optionnel)

```php
// Dans app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Vérification des factures en retard
    $schedule->command('factures:check-overdue')
             ->daily();

    // Alertes de stock faible
    $schedule->command('stocks:check-alerts')
             ->hourly();
}
```

### Sauvegarde

```bash
# Sauvegarde de la base de données
pg_dump your-database > backup.sql

# Restauration
psql your-database < backup.sql
```

## 🤝 Contribution

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## 📝 Licence

Ce projet est sous licence MIT - voir le fichier [LICENSE](LICENSE) pour plus de détails.

## 📞 Support

Pour toute question ou problème :
- **Email** : support@sogipas.com
- **Documentation** : [Wiki du projet](wiki)
- **Issues** : [GitHub Issues](issues)

---

**Développé avec ❤️ pour SOGIPAS - Gestion logistique moderne**
