# Base de données PostgreSQL

## Applications de test

### Fonctionnement

Les applications sont identifiées en suivant l'ordre de [l'alphabet radio](https://fr.wikipedia.org/wiki/Alphabet_radio) : 
1. `alpha.mij-test.<domaine>`
2. `bravo.mij-test.<domaine>`
3. `charlie.mij-test.<domaine>`
4. etc...

Pour déployer chacune de ces applications, c'est la branche `deploy/<identifiant>` qu'il faut _force push_ sur le commit désiré.

Pour afficher le dernier commit pour chacune de ces branches, voici une petite routine utile :

```bash
git fetch origin --prune 'refs/heads/deploy/*:refs/remotes/origin/deploy/*' && git for-each-ref \
  --format='%(refname:lstrip=3)%09%(objectname:short)%09%(authorname)%09%(committerdate:relative)%09%(contents:subject)' \
  'refs/remotes/origin/deploy/*' \
  | column -t -s $'\t'
```

### Provisionnement de PostgreSQL

Pour chaque application de test, créer un utilisateur et sa base du même nom :

```bash
psql "${DATABASE_URL}" -c "CREATE ROLE ${DATABASE} LOGIN PASSWORD ${PASSWORD}"
psql "${DATABASE_URL}" -c "CREATE DATABASE ${DATABASE} OWNER ${DATABASE}"
```