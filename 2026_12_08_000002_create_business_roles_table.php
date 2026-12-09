<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE business_roles (
                id uuid PRIMARY KEY DEFAULT uuidv7(),
                business_id uuid NOT NULL REFERENCES businesses(id) ON DELETE CASCADE,
                name varchar(100) NOT NULL,
                abilities text[] NOT NULL,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now(),
                UNIQUE (id, business_id),
                CONSTRAINT business_roles_abilities_check CHECK (
                    cardinality(abilities) > 0
                    AND array_ndims(abilities) = 1
                    AND array_lower(abilities, 1) = 1
                    AND abilities <@ ARRAY[
                        'business:configure', 'catalog:manage', 'appointments:view-all',
                        'appointments:view-own', 'appointments:attendance', 'appointments:book-for-customer',
                        'orders:manage', 'payments:record', 'packs:manage', 'reports:view'
                    ]::text[]
                )
            );
            CREATE UNIQUE INDEX business_roles_business_name_unique ON business_roles (business_id, lower(name));
            ALTER TABLE business_roles ENABLE ROW LEVEL SECURITY;
            ALTER TABLE business_roles FORCE ROW LEVEL SECURITY;
            CREATE POLICY business_roles_business_isolation ON business_roles
                USING (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid)
                WITH CHECK (business_id = NULLIF(current_setting('app.business_id', true), '')::uuid);
            ALTER TABLE members
                ADD COLUMN business_role_id uuid,
                ADD CONSTRAINT members_business_role_id_foreign
                    FOREIGN KEY (business_role_id, business_id) REFERENCES business_roles (id, business_id);
            SQL);

        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            DB::statement("select set_config('app.business_id', ?, true)", [$businessId]);
            $roleId = DB::scalar(<<<'SQL'
                INSERT INTO business_roles (business_id, name, abilities)
                VALUES (?, 'Colaborador', ARRAY['appointments:view-own', 'appointments:attendance'])
                RETURNING id
                SQL, [$businessId]);

            DB::table('members')->where('business_id', $businessId)->where('role', 'staff')
                ->update(['business_role_id' => $roleId]);
        }

        DB::statement("select set_config('app.business_id', '', true)");
        DB::unprepared(<<<'SQL'
            ALTER TABLE members
                ADD CONSTRAINT members_business_role_id_check CHECK (
                    (role <> 'staff' OR business_role_id IS NOT NULL)
                    AND (role <> 'owner' OR business_role_id IS NULL)
                );
            CREATE INDEX members_business_role_id_index ON members (business_role_id, business_id);

            CREATE OR REPLACE FUNCTION fn_seed_business_role() RETURNS trigger
                LANGUAGE plpgsql
                SET search_path = ''
            AS $$
            DECLARE
                previous_business text := pg_catalog.current_setting('app.business_id', true);
            BEGIN
                PERFORM pg_catalog.set_config('app.business_id', NEW.id::text, true);
                INSERT INTO public.business_roles (business_id, name, abilities)
                VALUES (NEW.id, 'Colaborador', ARRAY['appointments:view-own', 'appointments:attendance']);
                PERFORM pg_catalog.set_config('app.business_id', coalesce(previous_business, ''), true);
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER trg_seed_business_role AFTER INSERT ON businesses
                FOR EACH ROW EXECUTE FUNCTION fn_seed_business_role();

            -- Resolve the scope for session issuance even if staff was just deactivated.
            CREATE OR REPLACE FUNCTION fn_member_business_for_session(p_user_id uuid) RETURNS uuid
                LANGUAGE sql STABLE SECURITY DEFINER SET search_path = ''
            AS $$
                SELECT m.business_id FROM public.members m WHERE m.user_id = p_user_id
            $$;
            REVOKE ALL ON FUNCTION fn_seed_business_role() FROM PUBLIC;
            REVOKE ALL ON FUNCTION fn_member_business_for_session(uuid) FROM PUBLIC;
            SQL);

        $name = config()->string('database.connections.pgsql.username');
        $role = '"'.str_replace('"', '""', $name).'"';
        DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON business_roles TO {$role}");
        DB::statement("GRANT EXECUTE ON FUNCTION fn_member_business_for_session(uuid) TO {$role}");
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP FUNCTION fn_member_business_for_session(uuid);
            DROP TRIGGER trg_seed_business_role ON businesses;
            DROP FUNCTION fn_seed_business_role();
            ALTER TABLE members DROP COLUMN business_role_id;

            -- The previous API grants staff abilities from a fixed role.
            DELETE FROM personal_access_tokens AS tokens
            USING members
            WHERE tokens.tokenable_id = members.user_id
                AND tokens.tokenable_type = 'Src\Accounts\Users\Infrastructure\Persistence\Models\UserModel'
                AND members.role = 'staff';

            DROP TABLE business_roles;
            SQL);
    }
};
