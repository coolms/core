# Changelog

All notable changes to `coolms/core` are recorded here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versioning is described in the [CoolMS contributing guide](https://github.com/coolms/.github/blob/develop/CONTRIBUTING.md)
-- read it before assuming what a major number means here.

!! Entries dated before 2026-09-01 were **reconstructed** from tags and commit
history when this file was created. Every entry after that is written in the
same commit as the change it describes.

## Unreleased

### Added

- `Web\LinkSchemes`: the one rule for where a link a person wrote may lead. `ALLOWED` names the schemes (`http`,
  `https`, `mailto`, `tel`), `of(address)` reads an address's scheme the way a browser does (whitespace, control
  characters and case do not matter) and `allows(address)` answers for one address; an address with no scheme is
  allowed. Additive.
- `File\WholeFile::read(path)`: a file read to its end, or an `Exception\UnreadableFileException`. A read that breaks
  off in the middle makes `file_get_contents()` answer the part it had, with no more than a notice. Additive.
- `Web\LinkSchemes::isProtocolRelative(address)`: whether an address names a host without a scheme (`//host`, and the
  `\\host` and `/\host` a browser reads as the same). For a caller that wants no link to another host. Additive.

## 2.0.0-alpha9 - 2026-10-28

### Added

- `Settings\SettingsScope` (`Project`, `Installation`) and a per-key scope on
  `ModuleSettingsDefinition`: `defaultScope` (Project unless stated) and
  `scopes` for the keys that differ. `scopeOf(key)` answers where a value
  belongs; a pinned key (`envPins`) is always Installation, and declaring one
  Project is refused when the definition is built. `isInstallationOnly()` says
  whether every key is Installation. Additive: a block that says nothing is
  Project, as every block was before. What a settings store does with the scope
  (an Installation value is never written to a file a project commits) is the
  store's.

## 2.0.0-alpha8 - 2026-10-28

### Added

- `Site\ApplicationBaseUrlInterface`: the installation's application base URL, read-only -- where its admin and
  workspace answer, and what an absolute link is built from when nothing else names a host (a worker, a console
  command, a link built with no request). `baseUrl()` answers `https://host` or `scheme://host:port`, no path and no
  trailing slash, or null while the setting is not made; a consumer that needs it then refuses, never falling back to
  `localhost` or the router's default URI. Additive: nothing existing changes, and no new dependency.

## 2.0.0-alpha7 - 2026-10-27

### Added

- `Mail\SystemMailMark` and `Mail\SystemMailPurpose`: the mark on a message the platform sends as itself, as plain
  headers any module can add to a message it builds -- `X-CoolMS-Mail: system`, what it is for (`one-time-code`,
  `transactional` or `other`), and, for one carrying a code or a link, when it stops meaning anything
  (`X-CoolMS-Mail-Expires`). `SystemMailMark::headers()` gives them, `isMarked()`, `purposeFrom()` and
  `expiresFrom()` read them back, and `NAMES` lists every one, to be taken off before a message leaves. A purpose's
  `rank()` is its place in the release of held mail after a stop: one-time codes, then transactional, then the rest.
  Independent of `Channel\MessagePurpose`: what a message is for and whether the platform sends it as itself are
  separate questions. No new dependency.
- `Settings\SettingsValueCheckInterface` and `Settings\SettingsValueRefusal`: a module's rule on the values of a
  settings block that a form cannot state (one value needing something else to be installed or configured). The
  settings tier asks it with the whole block as it would be in force, refuses a save on any refusal and names each one
  (field, stable code, the reason the admin reads); a health check asks the same question of what is stored and
  reports each refusal as a warning. Collected under the `coolms.settings.value_check` tag. Additive: nothing existing
  changes.

## 2.0.0-alpha6 - 2026-10-26

### Added

- `Worker\WorkerHealthRecorderInterface`, `Worker\WorkerStartReporterInterface`,
  `Worker\WorkerRestartSignalInterface` and `Worker\WorkerExpectationInterface`:
  a long-running worker says how each unit of its work went and that it
  started (on which restart generation), learns from one counter-ordered
  signal that it must leave, and declares when work from it is expected,
  collected under the `coolms.worker_expectation` tag. Interfaces only: storing
  what workers report and showing it belong to a module.
- `Channel\DirectChannelInterface`: a channel that reaches one person (an SMS, a
  messenger chat), the person-to-person counterpart of
  `OutboundChannelInterface`. Registered under `coolms.direct_channel`; it
  declares its key, its address kind and the furthest status it reports, and
  `send(DirectMessage)` answers with a `SendOutcome` at once. A message is
  never sent twice: `send()` throws only when nothing reached the provider; a
  send that may have reached it is answered `Unknown` (possibly sent) and is
  never resent; a refusal is answered `Failed`. One channel per key.
- `Channel\DirectMessage` (sender, key, address, text, purpose; the sender and
  key name the attempt and come back on every later status),
  `Channel\MessagePurpose` (`otp`, `transactional`, `marketing`, declared by
  the sender), `Channel\DeliveryStatus` (progress only forward; a failure only
  before delivery; `unknown` moves nothing), `Channel\SendOutcome`.
- `Channel\DeliveryReceipt` and the `Channel\DeliveryReceiptReported` event: how
  a channel reports a status that arrives after the send, keyed by the sender
  and key, never by the provider's id.
- `Retention\RetentionPopulationInterface`: optional for a retention pruner.
  A pruner that implements it gives the population its expired rows are drawn
  from (`countPopulation()`), so a report can say "N of M"; one that does not
  is reported "N of unknown" -- unevaluable, never zero. Additive:
  `RetentionPrunerInterface` is unchanged and no implementer breaks.

## 2.0.0-alpha5 - 2026-10-22

### Added

- `Block\FormTexts` and `BlockField::$formTexts`: a block's group field can declare that it holds a form's text
  overrides -- a label or a help text per field, per locale -- and which choice field of the block picks the form.
  It is still an ordinary group (items `field`, `locale`, `label`, `help`), so an admin that knows nothing of it
  edits it as one. The module storing the block checks the overrides against the form when the block is saved; the
  form renderer applies only a label and a help text, to a field that exists.

- `Transaction\FailurePathWriterInterface`: `persist()` stores a record that must outlive a refusal on a
  connection of its own, committed before it returns -- never part of the unit of work around it.
- `Transaction\UnitOfWorkInterface` (application-facing: `transactional()`, `afterCommit()`) and
  `Transaction\UnitOfWorkOwnerInterface` (owner-facing: `begin()`, `commit()`, `discard()`, `isUsable()`,
  `ownerActive()`), with `UnitOfWorkException`: one commit owner per request, message handler and console command,
  the database transaction begun lazily at the first write or lock.

### Security

- `XmlFileLoader` parses with `LIBXML_NONET`: loading an XML configuration file never fetches
  anything over the network, whatever the file declares.

### Changed
- `Navi\DefaultNaviProviderInterface::getDefaultNodes()` no longer has a `template` key in its entries. A menu
  entry carries no template: where a page lives picks its frame, and what kind of page it is picks how its content is
  drawn. An implementation that still returns the key fails static analysis against the documented shape. Nothing at
  run time changes, because nothing reads the key.
- `CreatedAtProviderTrait::$createdAt` is write-once, with the semantics
  `CreatedByProviderTrait::$createdBy` already had: once set, by the
  constructor or by whatever builds the record, a second write throws
  `ImmutablePropertyException` and leaves the first value in place. A
  persistence layer that writes the raw value
  (`ReflectionProperty::setRawValue()`, PHP 8.4 and later) does not pass
  through the guard, so loading and refreshing a stored record are
  unaffected. Code that assigns `createdAt` on a record that already
  has one now throws; such code writes the raw value instead, as loading does.
- `BlameableTrait`, `CreatedByProviderTrait`, `UpdatedByProviderTrait` and
  `AccessedByProviderTrait` are no longer marked `@internal`. Consumers use
  them, so they are public API and follow its compatibility rules.

### Added
- `CoolMS\Core\Attribute\Sensitive`, a marker for a property that holds a
  secret or a value derived from one that still grants or proves access: a
  password hash, a second-factor secret, a token or its hash, a recovery or
  one-time code, or the ciphertext of any of these. Such a property is never
  public; an application's check of its entities reads the marker and refuses
  a public property that carries it, as it refuses one whose name says it holds
  a secret.
- `symfony/mailer` is suggested, and required for development:
  `RichMailSenderInterface::send()` throws its `TransportExceptionInterface`
  when a delivery fails, so an implementation of the interface needs it, and
  the static analysis of this package reads it.

### Fixed
- `UpdatedAtProviderTrait::$updatedAtAsString` asked whether `createdAt` was set
  before it formatted `updatedAt`. A class that used this trait without
  `CreatedAtProviderTrait` beside it always read `null`. Used through
  `TimestampableTrait`, which sets both, it read correctly. It now asks about
  `updatedAt` itself. Found by the test that now uses the trait on its own.

## 2.0.0-alpha4 - 2026-10-07

### Deprecated
- The host contract names `console` and `desk`: they are `admin` and
  `workspace` now (`site` is unchanged). Each old name is read as an alias of
  its new one wherever a name is read -- a module's `ui.yaml` entry and a
  theme's `contracts:` -- so a package still on an old name meets one already
  on the new name, in both directions. Without the alias a module still on
  `console` would be silently UNUSED under a theme on `admin`, not refused.
  The aliases are removed in the release after the one in which no package is
  counted on an old name.

### Changed
- `Ui\UiEntry::$contract` and the keys of `Ui\ThemeContracts::$versions` are
  canonical names: an entry or a theme written with `console` holds `admin`.
  Every comparison -- the matcher, `HostContracts::forContract()`, the
  one-theme-per-contract refusal -- is therefore made under the new names, and
  the verdict sentences print them. What was written is kept, for a report on
  who is still on an old name: `UiEntry::$declaredContract` and
  `ThemeContracts::$declaredNames`. A theme declaring one contract under both
  of its names is refused at construction: it would implement it twice.
  `UiEntry`'s constructor keeps its parameter names and order.

### Added
- `Ui\ContractName`: the host contracts' names (`ADMIN`, `WORKSPACE`, `SITE`),
  the deprecated ones and what each is now (`DEPRECATED`), and the reads every
  caller shares -- `canonical()`, `isDeprecated()`, `aliasesOf()`.
- `Identity\ElevationWindowInterface`: when this session's elevation expires.
  `ElevationInterface` answers a gate that decides NOW; work that starts now
  and finishes later -- a command sent to a worker -- needs to know whether the
  window will still be open when it gets there, so it can say so before it
  starts rather than stop half-done.
- `Rql\ExplainableEntity`: an entity a module offers for RQL inspection, and
  the tag that carries it. The catalogue belongs to whatever READS it -- a
  terminal's explain command, a documentation page -- so the platform declares
  the shape and the tag name, each module registers one per entity in its own
  compiler pass, and the reader collects the tag.
- `Console\ConsoleExposure`: the vocabulary a module uses to offer one of its
  console commands to a web terminal -- a tag name and the keys of its
  attributes (the verb, the permission, whether an elevated session is
  required, whether the run belongs in a worker). Constants, not an interface:
  a module writes an ordinary `#[AsCommand]` class and tags the service in its
  own compiler pass, and nothing in a core package reads the tag.
- `Backup\BundleRunnerInterface`, `Backup\BundleArchiverInterface` and
  `Backup\BackupTableSetInterface`: write a bundle or restore one, pack a
  bundle directory into one file and back, and everything the contributors'
  tables say about themselves. A bundle is the platform's data FORMAT and two
  features produce one -- a backup, and the snapshot an edge pulls -- so the
  verbs are declared here while the engine that performs them, which writes
  files and restores rows, belongs to whichever module owns backup.
- `Backup\BackupManifest`, which was `CoolMS\Core\Application\Backup\BackupManifest`:
  the manifest is the bundle format, and an edge reads one without owning an
  engine.
- `Config\ConfigOverrideReaderInterface`: "has anything overridden this
  config?", which is the platform's whole interest in stored config data. The
  config chain is consulted on every request, so reading is platform work;
  what is stored is one deployment's operator configuration, so writing is
  not. A host with nobody answering reads the files, which is what every host
  did before the table existed.
- `Sync\RowsChangedInterface`: what a module says when it writes rows with raw
  SQL, which the object manager cannot see -- the table and the row ids.
  Whatever keeps a change feed subscribes; the module names no feed and no
  recorder.
- `Sync\SectionPartitionInterface` and `Sync\BlobContributorInterface`, which
  were `ChangeFeed\SyncSectionPartitionInterface` and
  `ChangeFeed\SyncBlobContributorInterface`: the two declarations a module
  makes to whatever serves a change feed -- which partition a row belongs to,
  and how to hand over a blob. Named for the capability now that the feed
  itself is not here.
- `Messaging\RelayedOutboundInterface`, `Messaging\OutboundRelayed` and
  `Messaging\ProcessedMessageStoreInterface`: what a module says when an event
  must survive its own transaction and be relayed afterwards, what the platform
  dispatches when it has been, and the journal a consumer checks so an
  at-least-once delivery is safe to process twice. Three declarations; the
  machinery behind them -- the table, the relay, its heartbeat and the journal's
  rows -- belongs to whatever installs it, and is no longer here.
- `Ui\` -- the host-contract seam (the platform rule: hosts implement contracts, modules offer entries): `UiEntry` (what a
  module offers for a host contract: contract, `^MAJOR.MINOR` range,
  framework, entry file), `ThemeContracts` (what a theme declares it
  implements, name -> `MAJOR.MINOR`), `UiContractMatcher` (matched / unused /
  refused, with the sentence an operator reads: module, contract and range
  against theme and version), and two ports -- `UiEntryCatalogInterface` (the
  modules' `config/ui.yaml` files, read by the kernel that knows the config
  roots) and `InstalledThemeContractsInterface` (the installed themes'
  declarations, answered by the Theme module). `HostContracts` folds those
  declarations into the contracts in force: one installed theme per contract,
  a second refused by name -- "active" is the site's notion, and the console
  is served by the theme that ships it. A module never requires a contract:
  an entry no theme reads is unused; an entry a theme reads at a version the
  range does not include is refused by name.
- `Privacy\UserDataFootprint` and `Privacy\UserDataFootprintInterface`: the
  declaration a module places on the class that handles a person's data at
  account deletion -- category, label, tables, the action taken (delete,
  minimise, keep) and whether the category may be held under an obligation --
  and the marker that gets it collected. The platform's privacy guarantee rests
  on every module declaring its footprints and the deleting module reading them
  all, so the declaration is the platform's: a module at any level declares by
  importing this, and no module implements another's contract to do so. The
  holds register (the operator's obligations and durations) stays the
  reader's, named by the reader.
- `Form\FormId`, `Form\FormIdRegistryInterface` and, beside `DataGridConfig`,
  `RqlContextFactoryInterface`: the mark an API resource class carries to say
  which form renders it, the registry a manifest reads that mark back from,
  and the factory that turns a data grid declaration into the RQL context a
  list endpoint accepts. The implementations stay with the modules that own
  forms and grids; the contracts move here because the modules that mark a
  resource or serve a list sit at every level of the platform, some below the
  module that implements the contract -- a declaration to the platform is the
  platform's to own.
- `Outbox\RelayHeartbeat` and `Outbox\RelayHeartbeatInterface`: the record the
  outbox relay leaves of its own pass -- when, the batch asked for, the rows
  published, zero included -- and the port a monitor reads it through. Until
  now a relay that had stopped read exactly like one with nothing to do; an
  empty queue proves no consumer. The store behind the port has to be one the
  relay's process and the monitor's both reach.
- `Health\LivenessProbeInterface` and `Health\DependencyState`: the seam a module
  uses to declare ONE long-running dependency and the question that finds out
  whether it is alive. It sits beside `Retention\RetentionPrunerInterface` and
  `Outbox\OutboxBacklogInterface` because liveness is the same kind of thing --
  a declaration a module makes to the platform, which owns the collecting and the
  reporting while each module owns the question.
  It exists because a realtime node was dead for nine hours while a container
  lint, a smoke check and a full unit suite all stayed green: they
  read what the code says, and nothing asked what is running.
  `DependencyState` carries `configured` and `answered` as separate facts, so a
  dependency that is wired and dead cannot read as healthy, and carries the ASK
  itself beside the answer so a failing row says what was tried. A dependency the
  installation does not declare reports `absent`, never `ok`.
  The interface ships with ONE method and no default, deliberately: it is a
  published contract, so adding a member later would break every implementer in
  every installation. The seam grows through `DependencyState` -- a value object
  can gain an optional parameter without breaking anyone -- not through the
  interface.
- `Health\DependencyState::inconclusive()`, the fourth state, and the first time
  the seam grew the way the paragraph above says it would. It is for a question
  whose answer is compatible with a live dependency AND a dead one: an outbox
  relay over an empty outbox, a worker heartbeat nothing has dispatched.
  `status()` reports it as `unknown`; `isFailing()` does not count it. Calling it
  `ok` is the empty-queue trap -- the reasoning that makes queue depth useless
  for liveness -- and calling it `DOWN` cries wolf at every idle installation
  until the number stops being read. A doctor may say it does not know; it may
  not claim health it has not established. `DependencyStateTest` pins all four
  states and that the number counts exactly the silent required ones.

### Added
- `Outbox\OutboxBacklogInterface` and `Outbox\OutboxBacklog`: a read port for
  the undelivered half of the outbox -- unpublished rows, unpublished rows older
  than a threshold (the number that should be zero while a relay runs), and the
  oldest row's timestamp -- so a relay that stopped is visible to a monitor.

### Added

- `Analytics\ConsentCategory::Recognition` -- a second consent rung beside
  `analytics`, named for its purpose: `analytics` measures an audience over a
  reference that rotates daily, `recognition` recognises a browser across
  visits through a durable identifier issued to it. Two purposes, not two
  degrees of one. `ConsentCategory::implies()` declares the one entailment --
  recognising implies measuring -- and `ConsentCategory::closure()` applies
  it, so a canonical vector cannot say "recognition granted, analytics
  declined". The relation is declared once, here; the platform's consent
  ladder applies it where collection happens.
- `Analytics\CurrentRecognitionInterface` -- the fifth request-edge reader:
  the durable recognition id a request carries, or null. The edge only reads;
  the identifier is issued once, elsewhere, only after `recognition` is
  granted, and never computed from a request.
- `Analytics\AnalyticsEvent` gains `recognitionRef` (the durable id the row
  names, alongside the day's `visitorRef` and the signed-in `subjectRef` --
  three references, three sources, one column each) and `consentRecordId`
  (the recorded consent decision the row's vector rests on, null when the decision
  came from a cookie alone). `withRequestContext()` fills both only when
  absent; `withOnlyReferences()` returns the row with exactly the named
  references kept, which is how a consent ladder writes "everything except
  who". `consent` keeps its meaning -- what was in force at capture -- so rows
  written before decisions were recorded lose nothing and gain a null reference.
- Declares `support` -- `issues` and `source` -- so a page imported from this
  package, and the catalogue, know where a correction is filed. Packagist filled
  the gap from GitHub when the manifest was silent; the declared field is the
  one that holds on any registry.
- `Install\DeclaresPrerequisitesInterface` and `Install\InstallOrder`. An
  installer declares what it requires and what it provides, as opaque tokens
  (`system-user:admin`, `vfs-node:/`), and `InstallOrder::sort()` derives the
  run order from the declarations. It refuses -- `UnorderableInstallersException`,
  before anything runs -- when a requirement has no provider or the declarations
  form a cycle, naming every unsatisfied token and every member of the cycle
  rather than the first. Opt-in per installer: a non-declarer is placed by the
  class-name tie-break, which is the order it always had.
- `InstallOrder::sort()` takes a second argument, the tokens an EARLIER phase
  provided, and `InstallOrder::provisionsOf()` collects them. `coolms:install`
  sorts its structure and module phases separately, and an installer in the
  second may require what the first provided; sorting the second alone refused
  on a fact. Two of the tests are the case and its control.

- `Identity\ElevationInterface` and `Identity\ElevationGateInterface`, with
  `Identity\MembershipBypassGate` as the default implementation of the elevation gate.
  Membership of the administrators' group is who you are; elevation is what
  state you are in: temporary, self-obtained, expiring on its own. Every privileged gate asks
  `mayBypass()` instead of reading `$isAdmin` for itself, so the answer can move
  from membership to elevation in one place and -- the reason it is a port --
  can be rehearsed: a recording implementation counts EVALUATIONS beside
  would-refuse HITS per gate, so "no bypass observed" and "the elevation gate never ran"
  are different outputs. The default is the pre-existing behaviour, membership,
  uncounted, so hand-built fixtures keep constructing; the container wires the
  recording one. `Identity\ElevationShadowStoreInterface` is where a recording
  gate writes and the confirmation report reads: the writer and the reader are
  different modules, and neither may import the other.

Tests the application had been carrying for this package since the code
moved here: `ContentSeederTest`, `SeedGuardTest`, `ModuleSpaceSettingsTest`. Nothing under `src/` changes.

**The master key ring, as a contract.** `Secret\MasterKeyRingInterface` is
the set of at-rest master keys a host holds, in the order a reader tries them:
the current key, then -- during a rotation window -- the previous one. Writes
use the current key, always; reads try both, which is what makes a half-finished
rotation readable in every kind. `Secret\MasterKey` carries the 32 bytes and a
derived id (16 hex of the SHA-256), so a sealed value can name the key it was
sealed under and every host computes the same name. `Secret\SealedKindInterface`
is one kind of sealed value as the rotation sweep sees it -- a name and an
idempotent sweep -- with `Secret\RotationTally` for what the sweep found:
under the current key, under the previous key, under neither, not sealed at
all, re-sealed. `MasterKeyException` and `SealedValueException` name the two
failures apart: a key that is unusable, and a value that no held key opens.
The implementations live in `coolms/core-bundle`.

### Changed

- `Identity\UserInterface::$isRoot` is `$isAdmin`. There is one privilege tier
  above a signed-in user, `ROLE_ADMIN`, and the property is named for it. The
  application it was extracted from renamed the system user `root` to `admin`
  and folded `ROLE_ROOT` into `ROLE_ADMIN` on the same day; a consumer with a
  `root` account is not affected by this package, only by that application.
- `Install\VfsInstallerInterface`'s docblock now describes the order an
  installer actually gets: registration order (alphabetical) unless it
  declares, and the derived order when it does. It used to promise a
  dependency order nothing implemented.
- `Timestampable\ExpiresAtProviderTrait::$isExpired` asks the global clock,
  `Symfony\Component\Clock\Clock::get()`, instead of reading the wall with
  `new DateTimeImmutable()`. What uses the trait is an entity, which nothing
  wires, so it cannot be handed a clock; the framework's clock service reads
  the same global clock, so a test that freezes time with the component's
  `ClockSensitiveTrait` now decides every expiry this trait answers, and the
  services that inject `ClockInterface` agree with it. Nothing changes where no
  clock is set: the global clock is then the native one, the wall. No signature
  changed. `symfony/clock` is now a declared requirement; it was already
  installed, through `symfony/messenger`, and used by nothing here.

### Removed
- The `Terminal` namespace, entirely. A web terminal is an application's
  surface, not a platform contract: the classes under it were the shell's own
  input object, its path resolution, its ANSI helpers and a handler interface
  that nothing has implemented since the shell started running ordinary
  console commands. Each has moved to the module that uses it -- the path rule
  to VFS, whose paths it resolves; the rest to the terminal itself -- and the
  handler interface is gone, with no replacement, because the thing it
  contracted no longer exists.
- `Terminal\RqlExplainableEntityRegistry`: a shared registry modules called
  method calls on. Replaced by the tagged value above, which a removed module
  takes with it instead of leaving an entry behind.
- `Config\ConfigOverride` and `Config\ConfigOverrideRepositoryInterface`: the
  row that holds a saved config and the port it was written through. A table
  belongs to whatever installs it, and these rows are operator configuration,
  so both moved to the module that owns them. The platform keeps the read port
  above.
- The `ChangeFeed` namespace apart from the two declarations above: the change
  row and its vocabulary, the reader, pruner, recorder and row-source ports,
  and the capture of what a flush committed. A feed is rows in a table, and a
  table belongs to whatever installs it.
- The `Outbox` and `Inbox` namespaces: the message value and record, the
  appender, publisher, backlog and relay-repository ports, the relay
  heartbeat and the dedupe record. A platform contract says what a module
  declares; these said how one installation stores and relays it, which is an
  installation's own affair. What a module needs is in `Messaging` above.

- 77 classes that exactly one module of the application used, moved into
  that module: the Decision DMN AST, engine results, exceptions and
  validation contract (20); the Word block model and Tiptap mapping
  contracts (11); the Form field-item definitions and the YAML, PHP and XML
  config writers (8); the Theme content seeder, its guard and run (5);
  Content's block enums and space-provider contracts (4); Media's focal
  point, thumbnail config and two contracts (4); VFS's mime registries,
  renderable-engine contract and `ByteFormatter` (4); the Analytics
  segment-transition event and subject-segments reader (3); the Email OAuth
  contract, tokens and exception (3); the Scheduler trigger contract, kind
  and exception (3); and two each for Document, Editor, Mcp, Web and the
  Workflow validation contract, Navi's reorder event, and Settings' writer
  contract. A consumer that imported one of them from `CoolMS\Core` imports
  it from the module's Domain now. The contracts other modules implement stay
  here, and so does every type their signatures name:
  `Seed\SeedTargetInterface`, the mime provider contracts,
  `Form\ConfigWriterInterface`, `Form\FieldItemAdapterInterface`,
  `Settings\ModuleSettingsReaderInterface` and its exception,
  `Mail\Exception\MailCompositionException` (the `@throws` of the rich-mail
  contracts).
- Eight classes nothing called: `Exception\ReadonlyPropertyException`,
  `Exception\TranslatableExceptionTrait` (an implementation holds the triple
  itself), the five lifecycle events never dispatched (`PreSaveEvent`,
  `PostSaveEvent`, `PreDeleteEvent`, `PostDeleteEvent`, `OnDeleteEvent`;
  `OnCreateEvent` and `OnUpdateEvent` stay), and
  `Workflow\AbstractWorkflowAstVisitor`.
- Nine shared classes placed by the rule "a type in a contract's signature
  goes with the contract's owner; anything else to the module whose concept
  it is": the front-end stack enums (`Enum\FeStackType`, `SpaFramework`,
  `HybridFramework`, `InertiaAdapter`) to the Section module;
  `Event\NotificationRequested` to Notification; `Event\StartWorkflowRequested`
  to Workflow; `Space\ModuleSpaceSettings` to Settings;
  `VFS\FileKindProviderInterface` and `VFS\CreatableFileKind` to VFS, which
  collects the providers. The shared classes that stay do so by the same
  rule: the base domain event and `RecordedEventsTrait`, `LocalizedText`,
  `NaviNodeDefinition`, `ModuleSettingsDefinition`, the timestamp and
  blameable traits, the installer and API-resource and outbound-channel
  types, and every type a contract that stays names.
- Fifteen more shared classes placed with their owners once the rule that
  refused a concrete Domain class across the same level was retired (a Domain
  class is a Domain class; at package level an interface and a class are the
  same dependency): `Editor\EditorPanel` to Editor; `Identity\MembershipBypassGate`
  and `Identity\EntityWalkUserGroupResolver` to Identity (their contracts,
  `ElevationGateInterface` and `UserGroupResolverInterface`, stay); the
  definition catalog and lifecycle contracts with their types
  (`DefinitionCatalogProviderInterface`, `DefinitionCatalogFilter`,
  `DefinitionCatalogRow`, `DefinitionLifecycleProviderInterface`,
  `DefinitionLifecycleRefused`, `DefinitionNotFound`) to Definition, which
  collects them; `Form\DataSourceResolverInterface`, `DataSourceDefinition` and
  `DataSourceOption` to Form; `Link\LinkTargetResolverInterface`, `LinkTarget`
  and `ResolvedLink` to Link. Each collecting module registers the contract for
  autoconfiguration itself.

## 2.0.0-alpha3 - 2026-09-09
### Added

- `Template\ContextContributorInterface`, moved down from the application tier.
  Three contracts here extended the application's copy while that package
  required this one back -- the one dependency shape declaring cannot repair,
  because the declaration writes the cycle down instead of removing it. The old
  name survives there as a subtype with nothing added, so consumers typed
  against either still compile.
- The extension-point contracts a module implements: 44 seams that could
  previously only be implemented from inside an application, with the value
  objects and enums their signatures name -- 160 types. Which seams was asked of
  the container rather than of a naming convention: every type passed to
  `registerForAutoconfiguration()` is an extension point by definition.
- `ApiDescription` as a core contract. An attribute defined in an application
  can only ever describe that application's own routes, so a package shipping
  routes of its own had no way to describe them at all.
- The per-site space convention. `ModuleSpaceSettings` answers "which sites is
  this module turned on for" once for every module, leaving only the
  module-specific half -- what to create when a space is enabled -- to
  `SpaceProvisionerInterface`.
- The seeding guard and the block-type vocabulary, which application code and
  its tests already depended on.
- `BlockWidth` (full, two-thirds, half, third, quarter) and `BlockAlign` (top,
  middle, bottom, stretch), the horizontal and vertical halves of the block
  vocabulary, plus `BlockField::KIND_CHOICE`. Names rather than column counts,
  so the vocabulary means the same thing in a theme built on Bootstrap, on CSS
  grid, or on nothing.
- `ReservedFieldNames` and its exception, which sat in a module that never
  referenced them while their only consumer read them across a boundary.

### Changed

- A seed records which `extras` keys it wrote. The guard compared bodies only,
  so a landing page whose blocks an editor had rearranged still matched its
  recorded body hash, was called unedited, and had the arrangement overwritten.
- `coolms/rql` is declared. It was already reached from two public grid
  signatures; the dependency was correct and only the declaration was missing.
- Comments, docblocks and changelogs are ascii and no longer cite internal slice
  or ticket ids.
- Development-only files are export-ignored, so `composer require` no longer
  downloads them.

!! **Release this with the rest of generation 2.** Nothing in `CoolMS\Core\`
moved -- the domain package keeps the root prefix -- but the tiers above it were
renamed and their namespaces nested in this same generation.

## 2.0.0-alpha2 - 2026-09-03

### Added

The contracts module removal needs, which have been on `develop` since
2026-09-02 and were not in a tag:

- `Install\ModuleUninstallerInterface` -- what a module undoes when it is
  removed, and the name it is known by.
- `Install\ModuleNavigationRemoverInterface` -- the seam through which a
  navigation module withdraws the nodes an installation seeded. Whoever
  manages navigation implements it; nothing in this package does.
- `Install\PostInstallNoop` -- the no-op `postInstall()` the
  `ModuleInstallerInterface` docblock had been promising without providing.

!! **Release this whenever you release `coolms/core-bundle`.**
`ModuleArtifactRemover` in core-bundle 2.0.0-alpha2 requires
`ModuleNavigationRemoverInterface` by type. Pairing core-bundle 2.0.0-alpha2
with core 2.0.0-alpha1 gives a container that does not compile, and Composer
reports no conflict because `^2.0` admits both. That combination existed on
Packagist for roughly twenty minutes on 2026-09-03; this release ends it.
## 2.0.0-alpha1 - 2026-09-01

**A pre-release. It carries no compatibility promise**, which is the honest
statement of where the platform is: the shape is still moving, and a stable tag
would be a promise that cannot be kept yet.

Composer will not install it under default stability. Set

```json
"minimum-stability": "alpha",
"prefer-stable": true
```

in your root `composer.json`, then:

```
composer require coolms/core:^2.0
```

`prefer-stable` keeps every other dependency of yours on its newest stable
release, so this loosening applies to what actually needs it and nothing else.

This package requires no siblings, so `composer require coolms/core:^2.0@alpha`
also works. !! That shortcut does **not** carry to the packages built on it: a
stability flag applies to the package it names and not to what that package
requires in turn.

A bare `composer require coolms/core` resolves **successfully** to v1.0.0 --
the previous generation -- and reports success while doing it.

Releases are suspended while development is moving fast and there are no
external consumers of these packages. This tag establishes the baseline the
documentation describes; nothing follows it until somebody outside the project
installs one, at which point the release policy resumes.

### Added: the contracts a module implements from outside the application

Seven classes move here from the application so a package outside this tree can
name them: `Theme\ThemeProviderInterface`, `Theme\ThemeAssetsProviderInterface`
and `Theme\ThemeAssets`; `Identity\SystemUserProviderInterface` and
`Install\VfsInstallerInterface`, the first two seams published on request; and
`Install\DeclaresVfsPathsInterface` with `Install\VfsPathClaims`, by which an
installer states the VFS paths it claims and `coolms:install` reports two modules
claiming one.

A contract published at one end only is a seam nobody outside can reach: the DI
tag existed for each of these, the interface did not.

### The module-settings contract, so any module can declare one

`CoolMS\Core\Settings` -- `ModuleSettingsContributorInterface`,
`ModuleSettingsDefinition`, `ModuleSettingsReaderInterface` and
`EnvironmentInterface`. A module declares the settings blocks it owns by
implementing the contributor; the platform composes what a module ships, what an
operator saved, and what one site overrode, with environment variables beating
all three.

These interfaces lived in the application's own Settings module until now, and
that placement quietly decided who could use them. Module boundaries there bar a
module from importing a *sibling's* domain types, and Settings sits at the
foundation level -- so every module beside it (realtime transport, VFS,
identity, i18n, forms, sections, taxonomy) could **read** a setting, because an
interface is allowed across that line, but could not **declare** one, because
the definition is a concrete type. The result was a platform whose upper layers
were configurable and whose foundation was not, and nothing surfaced it until a
module at that level tried.

Core is the one place every module may depend on, so the contract belongs here.

**Upgrading: nothing to do unless you implemented these yourself.** They were
not part of any published Core release, so no published constraint can break.
An application that declared its own copies should point its imports at
`CoolMS\Core\Settings\` and delete them; the shapes are unchanged.

### The v2 generation -- a version number, and nothing else

This release moves `coolms/core` to `2.0.0` **without a single change to its
code**. Nothing was added, removed, renamed or fixed.

Every CoolMS platform package -- everything that requires `coolms/core` --
shares a major number, so that a set of packages carrying the same major is
known to work together. The whole set crosses to v2 at once, and this package
has nothing else in the crossing.

Before the shared major existed, `composer require coolms/entity-bundle`
resolved the entire set backwards onto its first generation -- including a
template engine from before output encoding existed -- and Composer reported
success. A shared major makes that resolution unreachable by accident.

**Upgrading: widen your constraint from `^1.0` to `^2.0`. There is nothing
else to do.** No class, signature, or behaviour changed. Breaks are announced as
deprecations in a minor and removed at a generation boundary; this boundary
removes none, because there were none to remove.

The standalone libraries published alongside the platform -- `coolms/rql`,
`coolms/rql-doctrine`, `coolms/dtmpl`, `coolms/dtmpl-bundle` -- do **not** take
this major. They have users who never touch CoolMS, and their numbers answer to
their own APIs.

## 1.0.0 - 2026-08-17

First release. The kernel contracts every other CoolMS package builds on: the
entity vocabulary, the persistence-neutral mapping attributes, domain events,
config loading, the outbox and inbox seams, and the interfaces modules
implement.
