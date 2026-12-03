import './bootstrap';
import workspaceNavigation from './workspace-navigation';
import profilePhoto from './profile-photo';
import './map';
import './calendar';
import './admin-rental-detail';
import './identity-verification';
import { evaluatePasswordStrength } from './password-strength';

document.addEventListener('alpine:init', () => {
    Alpine.data('workspaceNavigation', workspaceNavigation);
    Alpine.data('profilePhoto', profilePhoto);
    Alpine.data('passwordStrength', (wire, model) => ({
        get strength() {
            return evaluatePasswordStrength(wire.get(model));
        },
    }));
});
