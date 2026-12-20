<?php
declare(strict_types=1);

namespace App\PIM\Domain\Entity\Audit;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use JsonSerializable;
use UnitEnum;

#[ORM\Entity(repositoryClass: \App\Infrastructure\Persistence\Doctrine\Repository\Audit\DoctrineAuditLogRepository::class)]
#[ORM\Table(name: 'audit_log')]
#[ORM\Index(name: 'idx_audit_entity',  columns: ['entity_type', 'entity_id'])]
#[ORM\Index(name: 'idx_audit_actor',   columns: ['actor_user_id'])]
#[ORM\Index(name: 'idx_audit_created', columns: ['created_at'])]
#[ORM\Index(name: 'idx_audit_action',  columns: ['action'])]
final class M_AuditLog implements JsonSerializable
{
    // ---------------------------------------------------------------
    // Common entity-type constants (avoid typos in command handlers).
    // ---------------------------------------------------------------
    public const ENTITY_PRODUCT       = 'product';
    public const ENTITY_TRADE_ITEM    = 'trade_item';
    public const ENTITY_CATEGORY      = 'category';
    public const ENTITY_BRAND         = 'brand';
    public const ENTITY_MANUFACTURER  = 'manufacturer';
    public const ENTITY_PRICE_LIST    = 'price_list';
    public const ENTITY_ASSET         = 'asset';
    public const ENTITY_USER          = 'user';
    public const ENTITY_WORKSTATION   = 'workstation';
    public const ENTITY_CHANNEL       = 'channel';
    public const ENTITY_CustomClass   = 'custom_class';
    public const ENTITY_CustomFeature = 'custom_feature';
    public const ENTITY_ETIM          = 'etim_class';
    public const ENTITY_AuditLog          = 'auditlog';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'audit_id', type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(name: 'entity_type', type: 'string', length: 100)]
    private string $entityType;

    #[ORM\Column(name: 'entity_id', type: 'bigint')]
    private int $entityId;

    #[ORM\Column(name: 'action', type: 'string', length: 50, enumType: E_AuditAction::class)]
    private E_AuditAction $action;

    #[ORM\Column(name: 'actor_user_id', type: 'integer', nullable: true)]
    private ?int $actorUserId = null;

    #[ORM\Column(name: 'actor_ws_id', type: 'bigint', nullable: true)]
    private ?int $actorWorkstationId = null;

    /**
     * Format: ['field_name' => ['old' => mixed, 'new' => mixed], ...]
     *
     * @var array<string, array{old: mixed, new: mixed}>|null
     */
    #[ORM\Column(name: 'changed_fields', type: 'json', nullable: true)]
    private ?array $changedFields = null;

    #[ORM\Column(name: 'reason', type: 'string', length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    /**
     * Private so callers MUST go through record(). Doctrine bypasses this
     * via newInstanceWithoutConstructor() during hydration.
     */
    private function __construct(
        string $entityType,
        int $entityId,
        E_AuditAction $action,
        ?int $actorUserId,
        ?int $actorWorkstationId,
        ?array $changedFields,
        ?string $reason,
        ?DateTimeImmutable $createdAt,
    ) {
        if ($entityType === '') {
            throw new \InvalidArgumentException('AuditLog: entityType must not be empty.');
        }
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('AuditLog: entityId must be > 0.');
        }

        $this->entityType          = $entityType;
        $this->entityId            = $entityId;
        $this->action              = $action;
        $this->actorUserId         = $actorUserId;
        $this->actorWorkstationId  = $actorWorkstationId;
        $this->changedFields       = $changedFields;
        $this->reason              = $reason;
        $this->createdAt           = $createdAt ?? new DateTimeImmutable();
    }

    // ---------------------------------------------------------------
    // Factory
    // ---------------------------------------------------------------

    public static function record(
        string $entityType,
        int $entityId,
        E_AuditAction $action,
        ?int $actorUserId = null,
        ?int $actorWorkstationId = null,
        ?array $changedFields = null,
        ?string $reason = null,
        ?DateTimeImmutable $createdAt = null,
    ): self {
        return new self(
            $entityType,
            $entityId,
            $action,
            $actorUserId,
            $actorWorkstationId,
            $changedFields,
            $reason,
            $createdAt,
        );
    }

    // ---------------------------------------------------------------
    // Static helpers (the "logic" — used by command handlers)
    // ---------------------------------------------------------------

    /**
     * Compute a before/after diff suitable for changed_fields.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param list<string>         $ignoreKeys
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function diff(array $before, array $after, array $ignoreKeys = []): array
    {
        $changes = [];
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));

        foreach ($keys as $key) {
            if (in_array($key, $ignoreKeys, true)) {
                continue;
            }

            $old = self::normalizeValue($before[$key] ?? null);
            $new = self::normalizeValue($after[$key] ?? null);

            if ($old === $new) {
                continue;
            }

            $changes[$key] = ['old' => $old, 'new' => $new];
        }

        return $changes;
    }

    /**
     * Mask sensitive fields (passwords, api keys, tokens). Keeps the key
     * in the diff so you know *something* changed, but hides the value.
     *
     * @param array<string, mixed> $fields
     * @param list<string>         $sensitiveKeys
     * @return array<string, mixed>
     */
    public static function redact(array $fields, array $sensitiveKeys = []): array
    {
        $defaultSensitive = ['password', 'plain_password', 'api_key', 'api_key_hash', 'token', 'secret'];
        $sensitiveKeys = array_unique(array_merge($defaultSensitive, $sensitiveKeys));

        foreach ($fields as $key => $value) {
            if (in_array($key, $sensitiveKeys, true)) {
                $fields[$key] = is_array($value)
                    ? ['old' => '***', 'new' => '***']
                    : '***';
            }
        }

        return $fields;
    }

    /** @return list<string> */
    public function changedFieldNames(): array
    {
        return $this->changedFields === null ? [] : array_keys($this->changedFields);
    }

    // ---------------------------------------------------------------
    // Getters (no setters — append-only)
    // ---------------------------------------------------------------

    public function getId(): ?int { return $this->id; }
    public function getEntityType(): string { return $this->entityType; }
    public function getEntityId(): int { return $this->entityId; }
    public function getAction(): E_AuditAction { return $this->action; }
    public function getActorUserId(): ?int { return $this->actorUserId; }
    public function getActorWorkstationId(): ?int { return $this->actorWorkstationId; }

    /** @return array<string, array{old: mixed, new: mixed}>|null */
    public function getChangedFields(): ?array { return $this->changedFields; }

    public function getReason(): ?string { return $this->reason; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }

    public function isSystemAction(): bool
    {
        return $this->actorUserId === null;
    }

    // ---------------------------------------------------------------
    // Serialization (for API / admin panel)
    // ---------------------------------------------------------------

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'entity_type'    => $this->entityType,
            'entity_id'      => $this->entityId,
            'action'         => $this->action->value,
            'action_label'   => $this->action->label(),
            'actor_user_id'  => $this->actorUserId,
            'actor_ws_id'    => $this->actorWorkstationId,
            'changed_fields' => $this->changedFields,
            'reason'         => $this->reason,
            'created_at'     => $this->createdAt->format(DateTimeInterface::ATOM),
        ];
    }

    public function jsonSerialize(): array { return $this->toArray(); }

    // ---------------------------------------------------------------
    // Internal
    // ---------------------------------------------------------------

    private static function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof UnitEnum) {
            return $value->name;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }
        if (is_object($value) && method_exists($value, '__toString')) {
            return (string) $value;
        }
        // Arrays / objects are stored as-is; caller pre-normalizes if needed.
        return $value;
    }
}