import { render, screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import type { CardResult, CardView } from '../http/types'
import { formatGain, Gw2ForgeCard, type Gw2ForgeData, type Gw2ForgeProps } from './Gw2ForgeCard'

const card: CardView<Gw2ForgeProps> = {
  id: 'f',
  type: 'gw2-forge',
  title: null,
  span: 2,
  rows: 2,
  refresh: 3600,
  props: { title: 'GW2 Forge', service: 'GW2 Forge', url: 'https://gw2.example/alice', icon: 'https://gw2.example/build/favicon.svg' },
}

const data: Gw2ForgeData = {
  stockRead: true,
  options: [
    {
      name: 'Fiole de sang absolu',
      icon: 'https://render.guildwars2.com/file/aa/66949.png',
      quantity: 1250,
      kind: 'promote',
      output: 'Fiole de sang puissant',
      outputIcon: 'https://render.guildwars2.com/file/bb/66950.png',
      gain: 82775,
      link: 'https://gw2.example/alice/materiau/24294?quantite=1250',
    },
    {
      name: 'Os volumineux',
      icon: 'https://render.guildwars2.com/file/cc/66934.png',
      quantity: 818,
      kind: 'chain',
      output: 'Os très ancien',
      outputIcon: 'https://render.guildwars2.com/file/ee/66936.png',
      gain: 840,
      link: 'https://gw2.example/alice/materiau/24341?quantite=818',
    },
  ],
}
const result = (d: Gw2ForgeData): CardResult<Gw2ForgeData> => ({ status: 'ok', data: d, error: null, fetchedAt: '' })
const text = (el: Element) => (el.textContent ?? '').replace(/[\u00a0\u202f]/g, ' ')

describe('formatGain', () => {
  it('or, argent et cuivre, sans les parts nulles en tête', () => {
    expect(formatGain(82775)).toBe('+8 or 27 a 75 c')
    expect(formatGain(840)).toBe('+8 a 40 c')
    expect(formatGain(5)).toBe('+5 c')
    expect(formatGain(1_000_000)).toBe('+100 or 0 a 0 c')
  })
})

describe('Gw2ForgeCard', () => {
  it('liste les meilleures promotions, chacune vers son détail', () => {
    render(<Gw2ForgeCard card={card} result={result(data)} />)

    const list = screen.getByRole('list', { name: 'Promotions les plus rentables' })
    const [first, second] = within(list).getAllByRole('link')
    expect(first?.getAttribute('href')).toBe('https://gw2.example/alice/materiau/24294?quantite=1250')
    expect(text(first!)).toContain('Fiole de sang absolu')
    expect(text(first!)).toContain('Promouvoir en Fiole de sang puissant')
    expect(text(first!)).toContain('1 250 possédés')
    expect(text(first!)).toContain('+8 or 27 a 75 c')
    expect(text(second!)).toContain('Enchaîner jusqu’à Os très ancien')
    expect(screen.getByRole('link', { name: /Ouvrir/ }).getAttribute('href')).toBe('https://gw2.example/alice')
  })

  it('sans clé GW2, renvoie vers les réglages de gw2.home', () => {
    render(<Gw2ForgeCard card={card} result={result({ stockRead: false, options: [] })} />)

    expect(screen.getByText(/Pas de clé GW2/).textContent).toContain('Réglages')
    expect(screen.queryByRole('list')).toBeNull()
  })

  it('rien de rentable', () => {
    render(<Gw2ForgeCard card={card} result={result({ stockRead: true, options: [] })} />)

    expect(screen.getByText('Rien à promouvoir : tout vendre rapporte autant ou plus.')).toBeTruthy()
  })

  it('chargement', () => {
    const { container } = render(<Gw2ForgeCard card={card} result={null} />)

    expect(container.querySelector('[aria-busy="true"]')).not.toBeNull()
  })
})
