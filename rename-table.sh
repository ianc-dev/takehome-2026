#!/bin/sh

read -p "Enter your old table name : " oldtable
read -p "Enter your new table name : " newtable

sed -i -e "s/$oldtable/$newtable/g" ./takehome-wp/custom_lead_form.php

echo "New table name has been inserted."
