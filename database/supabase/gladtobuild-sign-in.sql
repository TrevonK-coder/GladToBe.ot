-- Applied to the shared Glad To Build Supabase project on 2026-12-15
-- (migrations gtb_shop_access_fn + gtb_shop_members). Kept here for reference.
-- The shop's own tables live in schema gtb_shop (Laravel migrations); these
-- live in public because they read the shared accounts.

-- The 7 Glad To Be group members who get a store on gladtobe.shop.
-- Matches a Glad To Build account by email, or (until the email is known)
-- by the person's TrendSync team name. Only platform super admins can edit it.
create table if not exists public.gtb_shop_members (
  id uuid primary key default gen_random_uuid(),
  store_name text not null unique,
  title text,
  email text unique check (email is null or email = lower(email)),
  team_name text,
  created_at timestamptz not null default now()
);
alter table public.gtb_shop_members enable row level security;
create policy gtb_shop_members_super on public.gtb_shop_members
  for all to authenticated using (public.platform_is_super()) with check (public.platform_is_super());

insert into public.gtb_shop_members (store_name, title, team_name) values
  ('Chef Kenar', 'Chef', 'Ken Aduda'),
  ('GTB Emzee', 'Founding member', 'Marvin Jude'),
  ('Lecco', null, null),
  ('GTB Nivral', null, null),
  ('GTB Zion', null, null),
  ('GTB Lofe', null, null)
on conflict (store_name) do nothing;

-- Called by the shop with the signed-in user's own token; returns only that user's access.
create or replace function public.gtb_shop_access()
returns jsonb
language sql
stable
security definer
set search_path = ''
as $$
  with me as (
    select u.id, lower(u.email) as email
    from auth.users u where u.id = auth.uid()
  ), t as (
    select t.name from public.team t, me
    where t.auth_id = me.id or lower(t.email) = me.email
    limit 1
  )
  select jsonb_build_object(
    'user_id', me.id,
    'email', me.email,
    'platform_level', (select pa.level from public.platform_admins pa where lower(pa.email) = me.email limit 1),
    'store_name', m.store_name,
    'store_title', m.title
  )
  from me
  left join public.gtb_shop_members m
    on m.email = me.email
    or (m.email is null and m.team_name is not null and lower(m.team_name) = lower((select name from t)))
  limit 1
$$;
revoke all on function public.gtb_shop_access() from public, anon;
grant execute on function public.gtb_shop_access() to authenticated;
