<?php
declare(strict_types=1);

namespace App\PIM\Domain\Enum\Audit;

enum E_AuditAction: string
{
    // --- Product lifecycle ---
    case ProductCreated      = 'product.created';
    case ProductUpdated      = 'product.updated';
    case ProductSubmitted    = 'product.submitted';
    case ProductApproved     = 'product.approved';
    case ProductRejected     = 'product.rejected';
    case ProductPublished    = 'product.published';
    case ProductUnpublished  = 'product.unpublished';
    case ProductArchived     = 'product.archived';
    case ProductDeleted      = 'product.deleted';
    case ProductCategoryAssigned = "product.categoryassigned";
    case ProductCategoryUnassigned = "product.categoryunassigned";
    case ProductCategorySetPrimary = "product.categorysetprimary";
    case ProductStateApproved = "product.stateapproved";
    case ProductStateArchived = "product.statearchived";
    case ProductStatePublished = "product.statepublished";
    case ProductStateRejected = "product.staterejected";
    case ProductStateSubmitted = "product.statesubmitted";
    case ProductStateUnpublished = "product.stateunpublished";
    case ProductTranslationRemove = "product.translationremoved";
    case ProductTranslationUpserted = "product.translationupserted";
    case ProductEtimAttached = "product.etimattached";
    case ProductEtimDettached = "product.etimdettached";
    case ProductAssetUpload = "product.assetuploaded";
    // --- Trade item ---
    case TradeItemCreated    = 'trade_item.created';
    case TradeItemUpdated    = 'trade_item.updated';
    case TradeItemDeleted    = 'trade_item.deleted';
    case TradeItemStatusChanged = 'trade_item.statuschange';
    case TradeItemTranslationAdd = 'trade_item.translationadd';
    // --- Category ---
    case CategoryCreated     = 'category.created';
    case CategoryToggled     = 'category.toggled';
    case CategoryMoved       = 'category.moved';
    case CategoryRenamed     = 'category.renamed';
    case CategoryDeleted     = 'category.deleted';
    
    // --- Brand / Manufacturer ---
    case BrandCreated        = 'brand.created';
    case BrandUpdated        = 'brand.updated';
    case BrandToggled        = 'brand.toggled';
    case ManufacturerCreated = 'manufacturer.created';
    case ManufacturerUpdated = 'manufacturer.updated';
    case ManufacturerToggled = "manufacturer.toggled";

    // --- Pricing ---
    case PriceListCreated        = 'price_list.created';
    case PriceListUpdated        = 'price_list.updated';
    case PriceListDeleted        = 'price_list.deleted';
    case TradeItemPriceUpsert   = 'trade_item_price.upserted';
    case TradeItemPriceRemoved   = 'trade_item_price.removed';
    case TradeItemVatUpserted     = 'trade_item_vat.upserted';
    case TradeItemVatRemoved     = 'trade_item_vat.removed';

    // --- Asset / DAM ---
    case AssetAdded              = 'asset.added';
    case AssetRemoved            = 'asset.removed';
    case AssetPrimaryChanged     = 'asset.primary_changed';

    // --- Identity ---
    case UserCreated             = 'user.created';
    case UserActivated           = 'user.activated';
    case UserDeactivated         = 'user.deactivated';
    case WorkstationCreated      = 'workstation.created';
    case WorkstationRenamed      = 'workstation.renamed';
    case WorkstationHeadAssigned = 'workstation.head_assigned';

    // --- Channel sync ---
    case ChannelCreated        = 'channel.created';
    case ChannelPublished        = 'channel.published';
    case ChannelUnpublished      = 'channel.unpublished';
    case ChannelSyncFailed       = 'channel.sync_failed';
    case ChannelSyncRetried      = 'channel.sync_retried';
    
    // --- CUSTOM CLASS  ---
    case CustomClassAttached = "customclass.attached";
    case CustomClassDettached = "customclass.dettached";
    case CustomClassFeatureAdded = "customclass.addedfeature";
    // --- CUSTOM FEATURE  ---
    case CustomFeatureAddValue = "customfeature.addvalue";
    case CustomFeatureRemoveValue = "customfeature.removevalue";
    // --- CUSTOM FEATURE  ---
    case ETIMAddValue = "etim.addvalue";
    case ETIMRemoveValue = "etim.removevalue";
    // --- Generic fallbacks ---
    case Created                 = 'created';
    case Updated                 = 'updated';
    case Deleted                 = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::ProductCreated     => 'Product created',
            self::ProductUpdated     => 'Product updated',
            self::ProductSubmitted   => 'Product submitted for review',
            self::ProductApproved    => 'Product approved',
            self::ProductRejected    => 'Product rejected',
            self::ProductPublished   => 'Product published',
            self::ProductUnpublished => 'Product unpublished',
            self::ProductArchived    => 'Product archived',
            self::ProductDeleted     => 'Product deleted',
            self::ProductCategoryAssigned     => 'Product category assigned',
            self::ProductCategoryUnassigned     => 'Product category unassigned',
            self::ProductCategorySetPrimary => "Product category has set primary",
            self::ProductStateApproved => "Product state set to approved",
            self::ProductStateArchived => "Product state set to archived",
            self::ProductStatePublished => "Product state set to published",
            self::ProductStateRejected => "Product state set to rejected",
            self::ProductStateSubmitted => "Product state set to sumbitt for review",
            self::ProductStateUnpublished => "Product state set to unpublished",
            self::ProductTranslationRemove => "Product translation removed",
            self::ProductTranslationUpserted => "Product translation upserted",
            self::ProductEtimAttached => "Product ETIM class attached",
            self::ProductEtimDettached => "Product ETIM class attached",
            self::ProductAssetUpload => "Product Asset uploaded",

            self::TradeItemCreated   => 'Trade item created',
            self::TradeItemUpdated   => 'Trade item updated',
            self::TradeItemDeleted   => 'Trade item deleted',
            self::TradeItemStatusChanged   => 'Trade item status changed',
            self::TradeItemTranslationAdd => 'Trade item translation added',
            self::CategoryCreated    => 'Category created',
            self::CategoryToggled    => 'Category toggled',
            self::CategoryMoved      => 'Category moved',
            self::CategoryRenamed    => 'Category renamed',
            self::CategoryDeleted    => 'Category deleted',
            self::BrandCreated       => 'Brand created',
            self::BrandUpdated       => 'Brand updated',
            self::BrandToggled       => 'Brand toggled',
            self::ManufacturerCreated => 'Manufacturer created',
            self::ManufacturerUpdated => 'Manufacturer updated',
            
            self::ManufacturerToggled => 'Manufacturer toggled',
            self::PriceListCreated   => 'Price list created',
            self::PriceListUpdated   => 'Price list updated',
            self::PriceListDeleted   => 'Price list deleted',
            self::TradeItemPriceUpsert => 'Trade item price upserted',
            self::TradeItemPriceRemoved => 'Trade item price removed',
            self::TradeItemVatUpserted   => 'Trade item VAT upserted',
            self::TradeItemVatRemoved   => 'Trade item VAT deleted',
            self::AssetAdded         => 'Asset added',
            self::AssetRemoved       => 'Asset removed',
            self::AssetPrimaryChanged => 'Primary asset changed',
            self::UserCreated        => 'User created',
            self::UserActivated      => 'User activated',
            self::UserDeactivated    => 'User deactivated',
            self::WorkstationCreated => 'Workstation created',
            self::WorkstationRenamed => 'Workstation renamed',
            self::WorkstationHeadAssigned => 'Workstation head assigned',
            self::ChannelCreated   => 'Channel craeted',
            self::ChannelPublished   => 'Product published to channel',
            self::ChannelUnpublished => 'Product unpublished from channel',
            self::ChannelSyncFailed  => 'Channel sync failed',
            self::ChannelSyncRetried => 'Channel sync retried',
            self::Created            => 'Created',
            self::Updated            => 'Updated',
            self::Deleted            => 'Deleted',
            
            self::CustomFeatureAddValue => "Added value to custom feature",
            self::CustomFeatureRemoveValue => "Removed value from custom feature",
            self::CustomClassAttached => "Attached custom class to product",
            self::CustomClassDettached => "Dettached custom class to product",
            self::CustomClassFeatureAdded => "Added feature to attachment",
            self::ETIMAddValue => "Added value to ETIM class",
            self::ETIMRemoveValue => "Removed value to ETIM class",
        };
    }

    /** Group by module, useful for filtering in UI. */
    public function module(): string
    {
        return str_contains($this->value, '.') ? explode('.', $this->value, 2)[0] : 'generic';
    }
    public function badgeClass(): string
    {
        $suffix = str_contains($this->value, '.')
            ? explode('.', $this->value, 2)[1]
            : $this->value;

        return match ($suffix) {
            'created', 'added', 'approved', 'activated', 'published', 'synced' => 'success',
            'updated', 'moved', 'renamed', 'retried', 'primary_changed', 'head_assigned' => 'info',
            'submitted', 'pending', 'unpublished'                                  => 'warning',
            'deleted', 'removed', 'rejected', 'deactivated', 'failed', 'archived'   => 'danger',
            default                                                                 => 'secondary',
        };
    }
}