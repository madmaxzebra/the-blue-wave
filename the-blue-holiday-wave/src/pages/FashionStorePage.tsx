import { Link, Navigate, useParams } from 'react-router-dom'
import { getFashionStore } from '../data/fashionStores'
import { LogoImg } from '../components/LogoImg'
import { ClaimPage } from '../components/community/ClaimPage'
import { ReviewSection } from '../components/community/ReviewSection'
import { PartnerGallery } from '../components/PartnerGallery'
import { PartnerSocialReel } from '../components/PartnerSocialReel'
import { applyOverrides, useOwnerContent } from '../lib/ownerContent'
import './FashionStorePage.css'

export function FashionStorePage() {
  const { storeId } = useParams()
  const content = useOwnerContent()
  const baseStore = getFashionStore(storeId)

  if (!baseStore) {
    return <Navigate to="/fashion" replace />
  }
  const store = applyOverrides(baseStore, content[baseStore.id])

  return (
    <section
      className={`page fashion-store fashion-store--${store.id}${store.photoFit === 'contain' ? ' fashion-store--cutouts' : ''}`}
    >
      <p className="fashion-store__back">
        <Link to="/fashion">← All fashion stores</Link>
      </p>

      <header className="fashion-store__head">
        <span
          className={`fashion-store__logo fashion-store__logo--img${store.logoLarge ? ' fashion-store__logo--large' : ''}${store.logoWide ? ' fashion-store__logo--wide' : ''}`}
        >
          <LogoImg
            src={store.logoImg}
            alt={store.name}
            label={store.logoLabel}
            color={store.logoColor}
            className={store.logoOnDark ? 'fashion-logo--on-dark' : undefined}
          />
          {store.logoCaption ? (
            <span className="fashion-store__logo-caption">{store.logoCaption}</span>
          ) : null}
        </span>
        <p className="page__kicker fashion-store__kicker">
          {store.partnerKicker ?? `${store.area} · Fashion & Lifestyle partner`}
        </p>
        <p className="page__lead fashion-store__tagline">{store.tagline}</p>
      </header>

      {store.socialReel ? (
        <>
          <p className="fashion-store__intro-top">{store.intro}</p>
          <PartnerSocialReel reel={store.socialReel} partnerName={store.name} />
        </>
      ) : null}

      <figure className="fashion-store__hero">
        <img src={store.heroImg} alt={`${store.name} collection`} />
        <figcaption>
          <span>Collection · Holidays season</span>
          <strong>{store.heroTitle}</strong>
          <p>{store.heroText}</p>
        </figcaption>
      </figure>

      <blockquote className="fashion-store__quote">“{store.quote}”</blockquote>

      <h3 className="fashion-store__section">This season’s looks</h3>
      <div className="fashion-store__looks">
        {store.looks.map((look) => (
          <article key={look.title} className="fashion-store__look">
            <img src={look.img} alt={look.title} />
            <div>
              <span className="fashion-store__tag">{look.tag}</span>
              <h4>{look.title}</h4>
              <p>{look.text}</p>
            </div>
          </article>
        ))}
      </div>

      <article
        className={`fashion-store__feature${store.visitBannerImg ? ' fashion-store__feature--stacked' : ''}`}
      >
        {store.visitBannerImg ? (
          <img
            className="fashion-store__visit-banner"
            src={store.visitBannerImg}
            alt=""
          />
        ) : (
          <img src={store.highlightImg} alt="" />
        )}
        <div>
          <p className="fashion-store__label">In store</p>
          {store.hideVisitHeading ? null : <h3>Visit {store.name}</h3>}
          {store.socialReel ? null : <p>{store.intro}</p>}
          {store.venue ? (
            <p className="fashion-store__location">
              <strong>{store.venue}</strong>
              {store.address ? <span>{store.address}</span> : null}
              {store.openingHours ? (
                <span className="fashion-store__hours">{store.openingHours}</span>
              ) : null}
              {store.phone ? <span>{store.phone}</span> : null}
            </p>
          ) : null}
          <p className="fashion-store__note">{store.shopNote}</p>
          {store.whatsapp ? (
            <p className="fashion-store__link-wrap">
              <a
                className="fashion-store__link fashion-store__link--wa"
                href={`https://wa.me/${store.whatsapp}`}
                target="_blank"
                rel="noopener noreferrer"
              >
                WhatsApp ↗
              </a>
            </p>
          ) : null}
          {store.email ? (
            <p className="fashion-store__link-wrap">
              <a className="fashion-store__link" href={`mailto:${store.email}`}>
                {store.email}
              </a>
            </p>
          ) : null}
          {store.websiteUrl ? (
            <p className="fashion-store__link-wrap">
              <a
                className="fashion-store__link"
                href={store.websiteUrl}
                target="_blank"
                rel="noopener noreferrer"
              >
                {store.websiteLabel ?? 'Visit online'} ↗
              </a>
            </p>
          ) : null}
          {store.mapsUrl ? (
            <p className="fashion-store__link-wrap">
              <a
                className="fashion-store__link"
                href={store.mapsUrl}
                target="_blank"
                rel="noopener noreferrer"
              >
                Open in Google Maps ↗
              </a>
            </p>
          ) : null}
        </div>
      </article>

      {store.mapsEmbed ? (
        <div className="fashion-store__map">
          <iframe
            src={store.mapsEmbed}
            width="100%"
            height="300"
            style={{ border: 0, borderRadius: '12px' }}
            allowFullScreen
            loading="lazy"
            referrerPolicy="no-referrer-when-downgrade"
            title={`${store.name} location`}
          />
        </div>
      ) : null}

      {!store.hideLifestyleStory ? (
        <article className="fashion-store__story">
          <img src={store.lifestyleImg} alt="" />
          <div>
            <p className="fashion-store__label">Lifestyle</p>
            <h3>{store.lifestyleTitle}</h3>
            <p>{store.lifestyleText}</p>
          </div>
          {store.lifestyleMarkImg ? (
            <p className="fashion-store__mark">
              <img src={store.lifestyleMarkImg} alt="" />
            </p>
          ) : null}
        </article>
      ) : null}

      <PartnerGallery photos={content[store.id]?.gallery} name={store.name} />

      <ClaimPage partnerId={store.id} partnerName={store.name} noun="store" />
      <ReviewSection partnerId={store.id} partnerName={store.name} />
    </section>
  )
}
