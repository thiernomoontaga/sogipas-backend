-- Script SQL pour créer toutes les tables SOGIPAS sur Neon Postgres
-- À exécuter directement dans l'interface Neon ou via psql

-- Table des utilisateurs (avec rôles)
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'caissiere' CHECK (role IN ('admin', 'gestionnaire', 'caissiere')),
    actif BOOLEAN DEFAULT true,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des catégories de marchandises
CREATE TABLE IF NOT EXISTS categories (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(255) UNIQUE NOT NULL,
    description TEXT NULL,
    actif BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des clients
CREATE TABLE IF NOT EXISTS clients (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    telephone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    adresse TEXT NOT NULL,
    statut VARCHAR(50) DEFAULT 'actif' CHECK (statut IN ('actif', 'attention', 'bloque')),
    limite_dette DECIMAL(15,2) DEFAULT 0,
    dette_actuelle DECIMAL(15,2) DEFAULT 0,
    nb_transactions INTEGER DEFAULT 0,
    total_achats DECIMAL(15,2) DEFAULT 0,
    actif BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des camions
CREATE TABLE IF NOT EXISTS camions (
    id SERIAL PRIMARY KEY,
    immatriculation VARCHAR(50) UNIQUE NOT NULL,
    chauffeur VARCHAR(255) NOT NULL,
    capacite INTEGER NOT NULL,
    statut VARCHAR(50) DEFAULT 'disponible' CHECK (statut IN ('disponible', 'en_route', 'charge', 'maintenance')),
    actif BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des marchandises
CREATE TABLE IF NOT EXISTS marchandises (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    categorie_id INTEGER REFERENCES categories(id) ON DELETE CASCADE,
    quantite_stock INTEGER DEFAULT 0,
    prix_achat DECIMAL(10,2) NOT NULL,
    prix_vente DECIMAL(10,2) NOT NULL,
    stock_status VARCHAR(50) DEFAULT 'normal' CHECK (stock_status IN ('normal', 'low', 'critical')),
    camion_id INTEGER NULL REFERENCES camions(id) ON DELETE SET NULL,
    date_arrivee DATE NULL,
    actif BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des factures
CREATE TABLE IF NOT EXISTS factures (
    id SERIAL PRIMARY KEY,
    numero_facture VARCHAR(50) UNIQUE NOT NULL,
    client_id INTEGER REFERENCES clients(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    montant_total DECIMAL(15,2) DEFAULT 0,
    montant_paye DECIMAL(15,2) DEFAULT 0,
    statut VARCHAR(50) DEFAULT 'impayee' CHECK (statut IN ('payee', 'impayee', 'partiellement_payee')),
    date_facture DATE NOT NULL,
    date_echeance DATE NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table pivot facture_marchandise
CREATE TABLE IF NOT EXISTS facture_marchandise (
    id SERIAL PRIMARY KEY,
    facture_id INTEGER REFERENCES factures(id) ON DELETE CASCADE,
    marchandise_id INTEGER REFERENCES marchandises(id) ON DELETE CASCADE,
    quantite INTEGER NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    montant_total DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(facture_id, marchandise_id)
);

-- Table des paiements
CREATE TABLE IF NOT EXISTS paiements (
    id SERIAL PRIMARY KEY,
    facture_id INTEGER REFERENCES factures(id) ON DELETE CASCADE,
    montant DECIMAL(15,2) NOT NULL,
    date_paiement DATE NOT NULL,
    methode VARCHAR(50) DEFAULT 'especes' CHECK (methode IN ('especes', 'virement', 'cheque', 'mobile_money')),
    reference VARCHAR(255) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des migrations Laravel
CREATE TABLE IF NOT EXISTS migrations (
    id SERIAL PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch INTEGER NOT NULL
);

-- Table des sessions
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    payload TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);

-- Table des tokens de réinitialisation de mot de passe
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes pour optimiser les performances
CREATE INDEX IF NOT EXISTS idx_clients_statut ON clients(statut);
CREATE INDEX IF NOT EXISTS idx_clients_email ON clients(email);
CREATE INDEX IF NOT EXISTS idx_marchandises_categorie ON marchandises(categorie_id);
CREATE INDEX IF NOT EXISTS idx_marchandises_stock_status ON marchandises(stock_status);
CREATE INDEX IF NOT EXISTS idx_factures_client ON factures(client_id);
CREATE INDEX IF NOT EXISTS idx_factures_statut ON factures(statut);
CREATE INDEX IF NOT EXISTS idx_factures_date ON factures(date_facture);
CREATE INDEX IF NOT EXISTS idx_paiements_facture ON paiements(facture_id);
CREATE INDEX IF NOT EXISTS idx_paiements_date ON paiements(date_paiement);

-- Insertion des données de base
INSERT INTO categories (nom, description, actif) VALUES
('Fruits', 'Fruits frais et exotiques', true),
('Légumes', 'Légumes frais et de saison', true),
('Céréales', 'Céréales et grains', true),
('Divers', 'Produits divers et autres marchandises', true)
ON CONFLICT (nom) DO NOTHING;

-- Insertion des utilisateurs de test
INSERT INTO users (name, email, password, role, actif) VALUES
('Admin Principal', 'admin@sogipas.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LeCt1uAjhZzX8QyOa', 'admin', true),
('Moussa Diop', 'gestionnaire@sogipas.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LeCt1uAjhZzX8QyOa', 'gestionnaire', true),
('Marie Diop', 'marie@sogipas.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LeCt1uAjhZzX8QyOa', 'caissiere', true)
ON CONFLICT (email) DO NOTHING;

-- Insertion des clients de test
INSERT INTO clients (nom, telephone, email, adresse, statut, limite_dette, dette_actuelle, nb_transactions, total_achats, actif) VALUES
('Mamadou Diallo', '+221771234567', 'mamadou@email.com', 'Dakar, Médina', 'actif', 2000000, 0, 45, 12500000, true),
('Aissatou Sow', '+221782345678', 'aissatou@email.com', 'Dakar, Pikine', 'actif', 1500000, 850000, 38, 9800000, true),
('Ibrahima Ndiaye', '+221763456789', 'ibrahima@email.com', 'Thiès', 'attention', 1500000, 1200000, 32, 8200000, true),
('Fatou Mbaye', '+221774567890', 'fatou@email.com', 'Dakar, Parcelles', 'bloque', 2000000, 2500000, 28, 7100000, true),
('Ousmane Ba', '+221785678901', 'ousmane@email.com', 'Saint-Louis', 'actif', 1000000, 0, 25, 6500000, true)
ON CONFLICT (email) DO NOTHING;

-- Message de confirmation
SELECT 'Tables SOGIPAS créées avec succès !' as message;