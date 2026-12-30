#!/bin/sh
# Gera os .svg a partir dos arquivos-fonte. Precisa de Java, Graphviz e do plantuml.jar (plantuml.com).
# Uso, dentro desta pasta: sh gerar.sh /caminho/do/plantuml.jar
set -e
java -jar "$1" -tsvg -nometadata ./*.puml
dot -Kneato -Tsvg mer-conceitual.dot -o mer-conceitual.svg
# Mede o texto com a Liberation Sans, livre e com as larguras da Arial, e deixa a Arial como primeira opção
sed -i -E 's/(font-family=")Liberation Sans"/\1Arial, Liberation Sans, sans-serif"/g' ./*.svg
