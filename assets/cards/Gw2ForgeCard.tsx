import type { CardComponent } from './registry'
import { ExternalLink } from '../ui/ExternalLink'
import { formatNumber } from '../ui/format'
import { ServiceIcon } from '../ui/ServiceIcon'

/** Props de Gw2ForgeCard::describe() côté PHP. `url` : page du profil dans gw2.home. */
export type Gw2ForgeProps = { title: string; service: string; url: string; icon: string | null }

export type Gw2ForgeOption = {
  name: string
  icon: string
  /** Quantité possédée */
  quantity: number
  kind: 'promote' | 'chain'
  /** Produit final (le dernier d'un enchaînement) */
  output: string | null
  outputIcon: string | null
  /** Gain médian par rapport à « vendre », en pièces de cuivre */
  gain: number
  link: string
}

/** Données de Gw2ForgeCard::fetch() côté PHP. */
export type Gw2ForgeData = {
  /** false : pas de clé GW2 dans gw2.home, stock inconnu */
  stockRead: boolean
  /** Meilleur gain d'abord, seulement ce qui rapporte plus que vendre */
  options: Gw2ForgeOption[]
}

/** Gain en cuivres → « +8 or 27 a 75 c », sans les parts nulles en tête. */
export function formatGain(copper: number): string {
  const parts = [
    [Math.floor(copper / 10_000), 'or'],
    [Math.floor(copper / 100) % 100, 'a'],
    [copper % 100, 'c'],
  ] as const
  const first = parts.findIndex(([n]) => n > 0)

  return '+' + parts.slice(first === -1 ? 2 : first).map(([n, unit]) => `${formatNumber(n)} ${unit}`).join(' ')
}

const action = (o: Gw2ForgeOption) => (o.kind === 'chain' ? `Enchaîner jusqu’à ${o.output}` : `Promouvoir en ${o.output}`)

const row = 'flex items-center gap-2.5 rounded-lg px-2 py-1.5 hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:hover:bg-slate-800'
const muted = 'rounded-xl bg-zinc-50 px-3 py-2.5 text-sm text-zinc-600 dark:bg-slate-800/50 dark:text-slate-300'

export const Gw2ForgeCard: CardComponent<Gw2ForgeProps, Gw2ForgeData> = ({ card, result }) => {
  const { title, service, url, icon } = card.props
  const data = result?.status === 'ok' ? result.data : null

  return (
    <div className="flex h-full flex-col gap-2.5">
      <header className="flex items-center gap-2">
        <span className="size-7 shrink-0 [&>*]:size-7 [&>span]:rounded-lg [&>span]:text-xs">
          <ServiceIcon icon={icon} name={service} />
        </span>
        <h3 className="min-w-0 truncate font-semibold text-zinc-900 dark:text-slate-50">{card.title ?? title}</h3>
        <span className="flex-1" />
        <ExternalLink href={url} className="shrink-0 rounded-md px-2 py-0.5 text-sm text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
          Ouvrir →
        </ExternalLink>
      </header>

      {data === null ? (
        <div aria-busy="true" className="min-h-0 flex-1 animate-pulse rounded-lg bg-zinc-100 dark:bg-slate-800" />
      ) : !data.stockRead ? (
        <p className={muted}>Pas de clé GW2 pour ce profil : ajoute-la dans les Réglages de gw2.home.</p>
      ) : data.options.length === 0 ? (
        <p className={muted}>Rien à promouvoir : tout vendre rapporte autant ou plus.</p>
      ) : (
        <ul aria-label="Promotions les plus rentables" className="-mx-2 flex min-h-0 flex-1 flex-col overflow-y-auto [scrollbar-width:thin]">
          {data.options.map((o) => (
            <li key={o.link} className="shrink-0">
              <ExternalLink href={o.link} className={row}>
                <span className="relative size-9 shrink-0">
                  <img loading="lazy" src={o.icon} alt="" className="size-9 rounded" />
                  {o.outputIcon && (
                    <img loading="lazy" src={o.outputIcon} alt="" className="absolute -right-1.5 -bottom-1.5 size-5 rounded ring-2 ring-white dark:ring-slate-900" />
                  )}
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-medium text-zinc-900 dark:text-slate-100">{o.name}</span>
                  <span className="block truncate text-xs text-zinc-500 dark:text-slate-400">
                    {action(o)} · {formatNumber(o.quantity)} possédés
                  </span>
                </span>
                <span className="shrink-0 text-sm font-semibold text-emerald-700 tabular-nums dark:text-emerald-400">{formatGain(o.gain)}</span>
              </ExternalLink>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
