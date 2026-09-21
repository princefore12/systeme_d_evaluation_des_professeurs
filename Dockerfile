# Utiliser une image Python slim comme base
FROM python:3.11-slim

# Créer un utilisateur non-root
RUN adduser --disabled-password --gecos '' appuser

# Définir le répertoire de travail
WORKDIR /app

# Installer les dépendances système nécessaires
RUN apt-get update && apt-get install -y --no-install-recommends \
    gcc \
    && rm -rf /var/lib/apt/lists/*

# Copier le fichier requirements.txt et installer les dépendances
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Copier le reste de l'application
COPY . .

# Rendre le script d'entrée exécutable
RUN chmod +x entrypoint.sh

# Donner la propriété des fichiers à l'utilisateur non-root
RUN chown -R appuser:appuser /app

# Basculer sur l'utilisateur non-root
USER appuser

# Exposer le port
EXPOSE 5000

# Utiliser le script d'entrée
CMD ["./entrypoint.sh"]
