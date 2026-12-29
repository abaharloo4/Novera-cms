import {
    AlignRight,
    Anchor,
    BarChart3,
    BookOpen,
    Box,
    ChevronDown,
    ChevronsDown,
    Clock,
    Code2,
    FileText,
    FolderKanban,
    Globe,
    Hash,
    Heading,
    Image as ImageIcon,
    Images,
    Info,
    LayoutGrid,
    LayoutPanelTop,
    List,
    MapPin,
    Megaphone,
    Minus,
    MousePointerClick,
    MoveVertical,
    PlayCircle,
    Quote,
    Share2,
    ShieldCheck,
    Sparkles,
    Star,
    Table,
    Video,
} from 'lucide-react';

interface WidgetIconProps {
    type: string;
    className?: string;
}

export function WidgetIcon({ type, className = 'h-4 w-4' }: WidgetIconProps) {
    switch (type) {
        case 'section':
            return <LayoutPanelTop className={className} aria-hidden="true" />;
        case 'container':
        case 'pro.posts_grid':
        case 'pro.loop_grid':
            return <LayoutGrid className={className} aria-hidden="true" />;
        case 'heading':
            return <Heading className={className} aria-hidden="true" />;
        case 'rich_text':
            return <AlignRight className={className} aria-hidden="true" />;
        case 'image':
        case 'image_box':
            return <ImageIcon className={className} aria-hidden="true" />;
        case 'gallery':
        case 'pro.slider':
            return <Images className={className} aria-hidden="true" />;
        case 'button':
            return <MousePointerClick className={className} aria-hidden="true" />;
        case 'divider':
            return <Minus className={className} aria-hidden="true" />;
        case 'spacer':
            return <MoveVertical className={className} aria-hidden="true" />;
        case 'safe_html':
            return <Code2 className={className} aria-hidden="true" />;
        case 'video':
            return <Video className={className} aria-hidden="true" />;
        case 'aparat':
            return <PlayCircle className={className} aria-hidden="true" />;
        case 'embed':
            return <Globe className={className} aria-hidden="true" />;
        case 'form':
            return <FileText className={className} aria-hidden="true" />;
        case 'icon':
        case 'pro.animated_headline':
            return <Sparkles className={className} aria-hidden="true" />;
        case 'icon_list':
        case 'pro.price_list':
            return <List className={className} aria-hidden="true" />;
        case 'icon_box':
            return <Box className={className} aria-hidden="true" />;
        case 'accordion':
            return <ChevronsDown className={className} aria-hidden="true" />;
        case 'tabs':
            return <FolderKanban className={className} aria-hidden="true" />;
        case 'toggle':
            return <ChevronDown className={className} aria-hidden="true" />;
        case 'alert':
            return <Info className={className} aria-hidden="true" />;
        case 'counter':
            return <Hash className={className} aria-hidden="true" />;
        case 'progress':
            return <BarChart3 className={className} aria-hidden="true" />;
        case 'testimonial':
            return <Quote className={className} aria-hidden="true" />;
        case 'social_icons':
            return <Share2 className={className} aria-hidden="true" />;
        case 'star_rating':
            return <Star className={className} aria-hidden="true" />;
        case 'map':
            return <MapPin className={className} aria-hidden="true" />;
        case 'trust_badges':
            return <ShieldCheck className={className} aria-hidden="true" />;
        case 'menu_anchor':
            return <Anchor className={className} aria-hidden="true" />;
        case 'pro.pricing_table':
            return <Table className={className} aria-hidden="true" />;
        case 'pro.countdown':
            return <Clock className={className} aria-hidden="true" />;
        case 'pro.call_to_action':
            return <Megaphone className={className} aria-hidden="true" />;
        case 'pro.table_of_contents':
            return <BookOpen className={className} aria-hidden="true" />;
        default:
            return <Box className={className} aria-hidden="true" />;
    }
}
