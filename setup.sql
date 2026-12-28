-- Run once in Supabase > SQL Editor.
-- FIRST create the admin user (Authentication > Users > Add user, with "Auto confirm"),
-- then put that same email on the line marked CHANGE below.
begin;
create table admins(user_id uuid primary key references auth.users(id) on delete cascade);
alter table admins enable row level security;

create function is_admin() returns boolean language sql stable security definer set search_path=public as
$$ select exists(select 1 from admins where user_id = auth.uid()) $$;

create table projects(
 id bigint generated always as identity primary key,
 sort int not null default 0,
 title text not null check (length(trim(title))>0),
 location text not null,
 category text not null check (category in ('Waterproofing','Epoxy flooring','Building')),
 status text not null check (status in ('In progress','Completed')),
 description text not null default '',
 media text[] not null default '{}',
 created_at timestamptz not null default now());
alter table projects enable row level security;
create policy "public read" on projects for select using (true);
create policy "admin write" on projects for all to authenticated using (is_admin()) with check (is_admin());

insert into storage.buckets(id,name,public,file_size_limit,allowed_mime_types)
values ('media','media',true,52428800,array['image/jpeg','image/png','image/webp','video/mp4','video/webm','video/quicktime']);
create policy "admin media" on storage.objects for all to authenticated
 using (bucket_id='media' and is_admin()) with check (bucket_id='media' and is_admin());

insert into projects(sort,title,location,category,status) values
(1,'Gofa apartment block 17-05B (first contract)','Addis Ababa','Building','In progress'),
(2,'Gofa apartment block 17-05B (second contract)','Addis Ababa','Building','In progress'),
(3,'Dire Dawa apartment and East Command building','Dire Dawa','Waterproofing','Completed'),
(4,'Megenagna 40/60 housing, 2B+G+13','Addis Ababa','Waterproofing','Completed'),
(5,'Bole Ayat 40/60 housing, 2B+G+10 (Nigusie Werqe BC)','Addis Ababa','Waterproofing','Completed'),
(6,'Waterproofing for United Construction PLC','Addis Ababa','Waterproofing','Completed'),
(7,'Waterproofing for Mohammed Yesuf BC','Addis Ababa','Waterproofing','Completed'),
(8,'Waterproofing for Getachew Atsebeha BC','Addis Ababa','Waterproofing','Completed'),
(9,'Waterproofing for Mela Engineering & Construction PLC','Addis Ababa','Waterproofing','Completed'),
(10,'Gofa Camp apartments','Addis Ababa','Waterproofing','In progress'),
(11,'Epoxy flooring for Ethiopian Construction Works Corporation','Addis Ababa','Epoxy flooring','In progress'),
(12,'Federal Police and Rapid Force apartments','Dire Dawa','Waterproofing','Completed'),
(13,'Afar Education Bureau head office maintenance','Afar','Building','Completed'),
(14,'Ana Sora Woreda administration','Guji, Oromia','Waterproofing','Completed'),
(15,'Shinile Health Center','Somali Region','Epoxy flooring','Completed'),
(16,'Pharmaceutical factory floors','Debre Birhan','Epoxy flooring','Completed'),
(17,'Social Security Administration building','Hawassa','Epoxy flooring','In progress'),
(18,'Social Security Administration building','Bahir Dar','Epoxy flooring','In progress'),
(19,'Janmeda peacekeeping G+3 building','Addis Ababa','Building','In progress'),
(20,'Bole Ayat 40/60 housing, 2B+G+10','Addis Ababa','Waterproofing','Completed'),
(21,'Meri Loke 40/60 housing, 2B+G+13','Addis Ababa','Waterproofing','Completed');

do $$ begin
 insert into admins select id from auth.users where email = 'CHANGE-ME@example.com'; -- CHANGE
 if not found then raise exception 'No user with that email. Create the admin user first.'; end if;
end $$;
commit;
