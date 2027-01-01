create table if not exists project_media (
    id bigserial primary key,
    project_id bigint not null references projects(id) on delete cascade,
    type varchar(5) not null,
    path varchar(255) not null,
    name varchar(255) not null,
    mime_type varchar(255),
    size bigint not null default 0,
    sort_order integer not null default 0,
    created_at timestamp(0),
    updated_at timestamp(0)
);
create index if not exists project_media_project_id_type_sort_order_index on project_media (project_id, type, sort_order);
alter table project_media enable row level security;
