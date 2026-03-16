# Lingz BarberCut — Guide d'installation & Déploiement

## 🗂 Structure du projet

```
lingz-barbercut/
├── index.php                  # Page d'accueil
├── reservation.php            # Formulaire de réservation (4 étapes)
├── success.php                # Page confirmation + ticket numérique
├── cancel.php                 # Page annulation
├── offline.html               # Page hors-ligne (PWA)
├── .htaccess                  # Sécurité Apache
│
├── config/
│   ├── app.php                # Config globale & helpers
│   └── database.php           # Connexion PDO MySQL
│
├── api/
│   ├── reserve.php            # POST — Créer une réservation
│   ├── services.php           # GET  — Lister les services
│   ├── slots.php              # GET  — Disponibilités journalières
│   └── cancel.php             # POST — Annuler une réservation
│
├── admin/
│   ├── login.php              # Connexion admin
│   ├── logout.php             # Déconnexion
│   ├── dashboard.php          # Tableau de bord + stats
│   ├── reservations.php       # Gestion des réservations
│   ├── calendar.php           # Quotas journaliers
│   ├── services.php           # Gestion services & tarifs
│   ├── settings.php           # Paramètres & comptes admin
│   ├── .htaccess
│   └── includes/
│       └── sidebar.php        # Navigation sidebar
│
├── assets/
│   ├── css/main.css           # Stylesheet complet
│   └── js/app.js              # JavaScript frontend
│
├── database/
│   └── schema.sql             # Schéma + données initiales
│
└── pwa/
    ├── manifest.json          # Manifest PWA
    ├── service-worker.js      # Service Worker (cache offline)
    └── icon-192.svg           # Icône app
```

---

## ⚙️ Prérequis

- PHP 8.0 ou supérieur
- MySQL 5.7 ou supérieur (ou MariaDB 10.4+)
- Apache avec mod_rewrite activé
- HTTPS recommandé en production (requis pour PWA)

---

## 🚀 Installation locale (XAMPP / Laragon / Wamp)

### 1. Copier les fichiers

```bash
# Copiez le dossier dans votre répertoire web
cp -r lingz-barbercut/ /var/www/html/
# ou pour XAMPP
cp -r lingz-barbercut/ C:/xampp/htdocs/
```

### 2. Créer la base de données

```bash
# Via ligne de commande MySQL
mysql -u root -p < database/schema.sql

# Ou via phpMyAdmin :
# 1. Créer une BDD nommée "lingz_barbercut"
# 2. Importer le fichier database/schema.sql
```

### 3. Configurer la connexion BDD

Éditez `config/database.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lingz_barbercut');
define('DB_USER', 'root');     // Votre utilisateur MySQL
define('DB_PASS', '');         // Votre mot de passe MySQL
```

### 4. Configurer l'URL de base

Éditez `config/app.php` :

```php
define('APP_URL', 'http://localhost/lingz-barbercut');
```

### 5. Accéder au site

- **Frontend** : http://localhost/lingz-barbercut/
- **Admin**    : http://localhost/lingz-barbercut/admin/login.php

**Identifiants admin par défaut :**
- Login : `admin`
- Mot de passe : `lingz2026`

⚠️ **Changez le mot de passe immédiatement** après la première connexion via Admin > Paramètres.

---

## 🔐 Sécurité

Le projet intègre les protections suivantes :

| Protection | Implémentation |
|-----------|----------------|
| SQL Injection | PDO + requêtes préparées sur toutes les requêtes |
| XSS | `htmlspecialchars()` sur tous les outputs |
| CSRF | Token d'annulation unique par réservation |
| Brute force | `sleep(1)` sur echec login + session PHP sécurisée |
| Race condition | Transaction MySQL + `FOR UPDATE` sur les slots |
| Double réservation | Vérification par téléphone + jour avant INSERT |
| Accès admin | Session vérifiée à chaque page via `requireAdmin()` |
| Fichiers sensibles | `.htaccess` bloque `.sql`, `.log`, `.env` |

---

## 📱 PWA — Installation mobile

Pour que la PWA fonctionne correctement :

1. Le site doit être servi en **HTTPS** (obligatoire pour Service Worker)
2. Le navigateur doit supporter les Service Workers (Chrome, Firefox, Safari iOS 11.3+)
3. Le fichier `pwa/service-worker.js` doit être à la racine ou accessible

**Sur Android (Chrome) :**
→ Menu ⋮ > "Ajouter à l'écran d'accueil"

**Sur iOS (Safari) :**
→ Bouton partage > "Sur l'écran d'accueil"

---

## 🧪 Tests à effectuer

### Tests Frontend
- [ ] Accès à l'accueil sans être connecté
- [ ] Sélection type Enfant → services enfant affichés
- [ ] Sélection type Adulte → services adulte affichés
- [ ] Sélection type VIP → service VIP affiché
- [ ] Sélection d'un jour → badge "Complet" si plein
- [ ] Formulaire : nom vide → message d'erreur
- [ ] Formulaire : téléphone invalide → message d'erreur
- [ ] Réservation complète → ticket généré avec code unique
- [ ] Ticket : bouton WhatsApp fonctionne
- [ ] Ticket : bouton annulation fonctionne avec bon token
- [ ] Double réservation même téléphone même jour → bloquée

### Tests Admin
- [ ] Login avec mauvais mot de passe → erreur
- [ ] Login avec bons identifiants → accès dashboard
- [ ] Dashboard : stats s'affichent correctement
- [ ] Réservations : filtres jour/type/statut fonctionnent
- [ ] Réservations : marquer comme confirmée / annulée / terminée
- [ ] Réservations : supprimer une réservation
- [ ] Calendrier : modifier quota d'un jour
- [ ] Calendrier : fermer/ouvrir un jour
- [ ] Services : modifier le prix d'un service
- [ ] Services : désactiver/activer un service
- [ ] Paramètres : changer le mot de passe
- [ ] Déconnexion → redirigé vers login

### Tests PWA
- [ ] Manifest accessible : `/lingz-barbercut/pwa/manifest.json`
- [ ] Service worker enregistré dans DevTools > Application
- [ ] Page s'affiche en mode avion (cache)
- [ ] Bannière d'installation apparaît (Chrome Android)

---

## 🔧 Configuration avancée

### Changer le préfixe des codes de réservation

Dans `config/app.php` :
```php
define('RESERVATION_PREFIX', 'LBC'); // Modifier ici
```

### Ajouter d'autres jours

Dans `config/app.php` :
```php
define('AVAILABLE_DAYS', [
    '2026-03-17' => 'Mardi 17 Mars',
    // Ajouter ici...
]);
```

Et dans la BDD :
```sql
INSERT INTO daily_slots (day_date, day_label, max_reservations)
VALUES ('2026-03-22', 'Dimanche 22 Mars', 60);
```

### WhatsApp du salon

Dans `success.php` (ligne ~55) :
```php
$waNum = '221770000000'; // Remplacer par le vrai numéro
```

---

## 🗺 Roadmap (évolutions futures)

1. **Paiement mobile** — Intégration Wave / Orange Money
2. **Notifications push** — Rappel la veille du RDV
3. **QR Code** — Scan à l'entrée du salon pour validation
4. **Programme fidélité** — Récompenses clients récurrents
5. **Multi-barbers** — Déploiement SaaS pour plusieurs salons
6. **Export Excel** — Export des réservations en CSV/XLSX

---

## 📞 Support

Lingz BarberCut · Korité 2026
Développé avec ❤️ pour digitaliser l'expérience barbershop au Sénégal.
