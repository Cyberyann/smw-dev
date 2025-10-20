FROM alpine:latest

# Installation de OpenJDK 21 JRE et des outils nécessaires
RUN apk add --no-cache \
    openjdk21-jre-headless \
    wget \
    bash

# Définition de la version de Fuseki
ENV FUSEKI_VERSION=5.6.0

# Création des répertoires
RUN mkdir -p /opt/fuseki

# Installation de Fuseki
COPY apache-jena-fuseki-${FUSEKI_VERSION}.tar.gz /tmp/fuseki.tar.gz
RUN tar -xzf /tmp/fuseki.tar.gz -C /opt && \
    mv /opt/apache-jena-fuseki-${FUSEKI_VERSION}/* /opt/fuseki/ && \
    rm -rf /tmp/fuseki.tar.gz /opt/apache-jena-fuseki-${FUSEKI_VERSION}

# Rédcupération du fichier de configuration
COPY config.ttl /opt/fuseki

# Variables d'environnement Java
ENV JAVA_HOME=/usr/lib/jvm/java-21-openjdk
ENV PATH="/opt/fuseki:${PATH}"

# Exposition du port par défaut
EXPOSE 3030

# Définition du répertoire de travail
WORKDIR /opt/fuseki

# Commande de démarrage en mode standalone
CMD ["/opt/fuseki/fuseki-server", "--config", "/opt/fuseki/config.ttl"]