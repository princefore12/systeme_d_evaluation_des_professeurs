from app import app, db, Classe, Matiere

def init_db():
    with app.app_context():
        # Créer les tables sans supprimer les existantes
        db.create_all()

        # Ajouter des données d'exemple seulement si la table est vide
        if Classe.query.count() == 0:
            classes = ['L1', 'L2', 'L3']
            for nom in classes:
                db.session.add(Classe(nom=nom))
        
        if Matiere.query.count() == 0:
            matieres = ['Algorithmique', 'Bases de Données', 'Réseaux', 'Électronique']
            for nom in matieres:
                db.session.add(Matiere(nom=nom))

        db.session.commit()
        print("Base de données initialisée avec succès.")

if __name__ == "__main__":
    init_db()
