import Alpine from 'alpinejs';
import {
    createIcons,
    ArrowLeft,
    ArrowRight,
    Banknote,
    BarChart3,
    Calendar,
    Check,
    CircleCheck,
    Circle,
    CircleDot,
    Share2,
    MessageCircle,
    Inbox,
    CircleX,
    Clock,
    ClipboardList,
    Copy,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    History,
    House,
    IdCard,
    KeyRound,
    LayoutDashboard,
    Link,
    Lock,
    LogIn,
    LogOut,
    Menu,
    Pencil,
    Contact,
    CalendarDays,
    PiggyBank,
    Receipt,
    Phone,
    Plus,
    RefreshCcw,
    Search,
    Settings,
    ShieldCheck,
    TriangleAlert,
    Undo2,
    Upload,
    User,
    UserPlus,
    Users,
    Wallet,
    X,
} from 'lucide';

const icons = {
    ArrowLeft,
    ArrowRight,
    Banknote,
    BarChart3,
    Calendar,
    Check,
    CircleCheck,
    Circle,
    CircleDot,
    Share2,
    MessageCircle,
    Inbox,
    CircleX,
    Clock,
    ClipboardList,
    Copy,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    History,
    House,
    IdCard,
    KeyRound,
    LayoutDashboard,
    Link,
    Lock,
    LogIn,
    LogOut,
    Menu,
    Pencil,
    Contact,
    CalendarDays,
    PiggyBank,
    Receipt,
    Phone,
    Plus,
    RefreshCcw,
    Search,
    Settings,
    ShieldCheck,
    TriangleAlert,
    Undo2,
    Upload,
    User,
    UserPlus,
    Users,
    Wallet,
    X,
};

const renderIcons = () => createIcons({ icons, attrs: { 'aria-hidden': 'true' } });

/**
 * Disables a form's submit buttons after the first submission to prevent
 * duplicate entries, and optionally asks for confirmation first.
 */
Alpine.data('submitOnce', (confirmMessage = null) => ({
    submitting: false,
    submit(event) {
        if (this.submitting) {
            event.preventDefault();
            return;
        }

        if (confirmMessage && !window.confirm(confirmMessage)) {
            event.preventDefault();
            return;
        }

        this.submitting = true;
    },
}));

/**
 * Copies text to the clipboard with a short "copied" state.
 */
Alpine.data('copyText', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const input = document.createElement('textarea');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            input.remove();
        }

        this.copied = true;
        setTimeout(() => (this.copied = false), 2500);
    },
}));

/**
 * Shows a temporary loading state on download links (exports).
 */
Alpine.data('downloadLink', () => ({
    loading: false,
    start() {
        this.loading = true;
        setTimeout(() => (this.loading = false), 4000);
    },
}));

/**
 * Shows the selected file name and size for file inputs.
 */
Alpine.data('filePicker', (maxBytes) => ({
    fileName: null,
    tooLarge: false,
    pick(event) {
        const file = event.target.files[0];
        this.fileName = file ? `${file.name} (${(file.size / 1048576).toFixed(1)} MB)` : null;
        this.tooLarge = file ? file.size > maxBytes : false;
    },
}));

window.Alpine = Alpine;

document.addEventListener('alpine:initialized', renderIcons);
document.addEventListener('DOMContentLoaded', renderIcons);

Alpine.start();
