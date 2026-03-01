# AMS Réseau – Ma Box

## Présentation du projet

Ce projet est une simulation d’une box internet réalisée sous Linux.  
Le but était de comprendre concrètement comment fonctionne un réseau local et comment une box gère les services comme le DHCP, le DNS et les adresses IP.

J’ai développé une interface web en PHP qui permet d’administrer ces services directement depuis un navigateur. L’idée était de créer une petite box pédagogique capable de gérer un réseau local comme une vraie box internet.

Ce projet m’a permis d’apprendre l’administration système et de mieux comprendre le fonctionnement des services réseau sous Linux.

---

## Fonctionnalités

L’interface web permet de :

- Configurer le DHCP (plage d’adresses IP, activation, durée du bail)
- Réserver une adresse IP fixe pour un appareil (association MAC → IP)
- Modifier le domaine DNS local
- Activer un mode DynDNS si le service est installé
- Gérer les règles du firewall (nftables)
- Permettre aux clients du réseau local d’accéder à Internet grâce au NAT
- Envoyer des messages à l’administrateur via un système de messagerie avec base de données
- Consulter les réponses de l’administrateur

Il existe un mode simple et un mode avancé pour la configuration du DHCP afin de rendre l’interface plus accessible.

---

## Architecture réseau

La box fonctionne avec deux interfaces réseau :

- enp0s8 : côté Internet (WAN, en DHCP)
- enp0s9 : côté réseau local (LAN, 192.168.10.1/24)

Schéma simplifié :

Internet  
   |  
enp0s8 (DHCP)  
   |  
Linux – Ma Box  
   |  
enp0s9 (192.168.10.1)  
   |  
Clients du réseau local  

La machine fait également du NAT pour permettre aux appareils du réseau local d’accéder à Internet.

---

## Technologies utilisées

- Ubuntu Server
- Apache
- PHP
- MySQL
- ISC DHCP Server
- BIND9
- ddclient (DynDNS)
- nftables
- UFW
- Cloud-init / Netplan

---

## Organisation du projet

- html/ : Interface web (pages PHP)
- dhcp/ : Fichiers de configuration DHCP
- bind/ : Fichiers de configuration DNS
- nftables.conf : Configuration du firewall
- 50-cloud-init.yaml : Configuration réseau
- reservations.conf : Réservations IP statiques

---

## Sécurité

Dans ce projet :

- Les requêtes SQL utilisent PDO avec des requêtes préparées.
- Les données entrées par l’utilisateur sont validées.
- Le firewall filtre les connexions entrantes.
- Les services sont séparés entre WAN et LAN.

Les mots de passe et identifiants ne doivent pas être publiés en clair dans un projet public. Il est recommandé d’utiliser des variables d’environnement ou un fichier de configuration non versionné.

---

## Objectif pédagogique

Ce projet a été réalisé dans un but pédagogique afin de comprendre :

- Le fonctionnement d’un serveur DHCP
- Le rôle d’un serveur DNS
- Le principe du NAT
- La configuration d’un firewall
- L’interaction entre une interface web et des services système Linux

---

## Ce que j’ai appris

Grâce à ce projet, j’ai appris :

- À configurer des services réseau sous Linux
- À structurer un projet technique complet
- À relier une interface web à des services système
- À mieux comprendre le fonctionnement d’un réseau local

Ce projet m’a permis de progresser en réseau et en administration système.