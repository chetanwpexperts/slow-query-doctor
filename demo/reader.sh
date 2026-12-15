# Sourced by the official MySQL image after schema.sql.
reader_password="$(cat /run/doctor/password)"
docker_process_sql <<SQL
CREATE USER 'doctor'@'%' IDENTIFIED BY '${reader_password}';
GRANT SELECT ON sqldoctor.orders TO 'doctor'@'%';
GRANT SELECT ON sqldoctor.customers TO 'doctor'@'%';
GRANT SELECT ON sqldoctor.products TO 'doctor'@'%';
SQL
unset reader_password
