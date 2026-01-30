import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

export function useAuthorization(){
    const page = usePage();
    const userPermissions = computed(() => page.props.auth.permissions);
    const isSuperAdmin = computed(() => page.props.auth.isSuperAdmin);

    const hasPermission = (pPermissions) => {
        let hasPermission = true;
        if(pPermissions){
            if(isSuperAdmin.value) return true;
            let permissions = [];
            if(Array.isArray(pPermissions)){
                permissions = pPermissions;
            }else{
                permissions = [pPermissions];
            }
            permissions.forEach(permission => {
                if(!userPermissions.value.includes(permission)){
                    hasPermission = false;
                }
            });
        }
        return hasPermission;
    }

    return {
        hasPermission
    }
}