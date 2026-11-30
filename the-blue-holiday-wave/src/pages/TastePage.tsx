import { PartnerDirectory } from '../components/PartnerDirectory'
import { tastePartners } from '../data/tastePartners'

export function TastePage() {
  return (
    <PartnerDirectory
      kicker="Restaurants & Bars"
      title="Restaurants & bars"
      lead="Browse restaurants and bars for the holidays. Tap a place for its page — one partner, one story."
      basePath="/taste"
      partners={tastePartners}
      foot="All listings are real restaurants and bars in Curaçao with verified contact details. Tap any name for the full page, hours, WhatsApp, and directions."
    />
  )
}
