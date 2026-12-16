
import { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  Image,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  Alert,
  RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import { useLocalSearchParams, useRouter } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../constants/api';


const COLORS = {
  primary: '#7C3AED',
  primaryLight: '#F3E8FF',
  background: '#F8F7FC',
  white: '#FFFFFF',
  text: '#252238',
  secondary: '#77738A',
  border: '#EAE7F0',
  green: '#16A34A',
  red: '#DC2626',
  disabled: '#C4BFCF',
};

type Event = {
  id: number;
  event_name: string;
  slug?: string;
  artist_name?: string;
  description?: string;
  poster?: string;
  poster_url?: string;
  event_date: string;
  start_time?: string;
  end_time?: string;
  venue: string;
  address?: string;
  status?: string;
};

type TicketCategory = {
  id: number;
  event_id: number;
  ticket_name: string;
  price: number;
  quota: number;
  reserved_qty: number;
  sold_qty: number;
  available_qty: number;
  max_per_order: number;
  sale_start?: string;
  sale_end?: string;
  status?: string;
};

export default function EventDetailScreen() {
  const router = useRouter();
  const { eventId } = useLocalSearchParams<{ eventId: string }>();

  const [event, setEvent] = useState<Event | null>(null);
  const [tickets, setTickets] = useState<TicketCategory[]>([]);
  const [selectedTicket, setSelectedTicket] =
    useState<TicketCategory | null>(null);
  const [quantity, setQuantity] = useState(1);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');

  const formatPrice = (price: number) => {
    return 'Rp ' + Number(price || 0).toLocaleString('id-ID');
  };

  const formatDate = (date: string) => {
    if (!date) return '-';

    const parsedDate = new Date(date);
    if (isNaN(parsedDate.getTime())) return date;

    return parsedDate.toLocaleDateString('id-ID', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
  };

  const formatTime = (time?: string) => {
    if (!time) return '';

    return time.substring(0, 5);
  };

  const getPosterUrl = () => {
    if (!event) return null;

    if (event.poster_url) {
      if (event.poster_url.startsWith('http')) {
        return event.poster_url;
      }

      return `${API_BASE_URL}/${event.poster_url.replace(/^\/+/, '')}`;
    }

    if (event.poster) {
      return `${API_BASE_URL}/assets/image/${event.poster}`;
    }

    return null;
  };

  const loadEventDetail = useCallback(async () => {
    if (!eventId) {
      setError('ID event tidak ditemukan.');
      setLoading(false);
      return;
    }

    try {
      setError('');

      const token = await AsyncStorage.getItem('authToken');

      const headers: Record<string, string> = {
        Accept: 'application/json',
      };

      if (token) {
        headers.Authorization = `Bearer ${token}`;
      }

      const [eventResponse, ticketResponse] = await Promise.all([
        fetch(`${API_BASE_URL}/api/v1/events/${eventId}`, {
          method: 'GET',
          headers,
        }),
        fetch(`${API_BASE_URL}/api/v1/events/${eventId}/tickets`, {
          method: 'GET',
          headers,
        }),
      ]);

      const eventResult = await eventResponse.json();
      const ticketResult = await ticketResponse.json();

      if (!eventResponse.ok) {
        throw new Error(
          eventResult.message || 'Gagal mengambil detail event.'
        );
      }

      if (!ticketResponse.ok) {
        throw new Error(
          ticketResult.message || 'Gagal mengambil kategori tiket.'
        );
      }

      const eventData = eventResult.data?.event || eventResult.data;

      if (!eventData || !eventData.id) {
        throw new Error('Data event tidak ditemukan.');
      }

      setEvent(eventData);

      const ticketData =
        ticketResult.data?.tickets ||
        ticketResult.data ||
        eventResult.data?.tickets ||
        [];

      setTickets(Array.isArray(ticketData) ? ticketData : []);

      setSelectedTicket(null);
      setQuantity(1);
    } catch (err: any) {
      console.error('Event Detail Error:', err);
      setError(err.message || 'Terjadi kesalahan saat mengambil data.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [eventId]);

  useEffect(() => {
    loadEventDetail();
  }, [loadEventDetail]);

  const onRefresh = () => {
    setRefreshing(true);
    loadEventDetail();
  };

  const handleSelectTicket = (ticket: TicketCategory) => {
    if (Number(ticket.available_qty) <= 0) {
      Alert.alert('Tiket Habis', 'Kategori tiket ini sudah habis.');
      return;
    }

    setSelectedTicket(ticket);
    setQuantity(1);
  };

  const increaseQuantity = () => {
    if (!selectedTicket) return;

    const maximum = Math.min(
      Number(selectedTicket.available_qty),
      Number(selectedTicket.max_per_order || 4)
    );

    if (quantity >= maximum) {
      Alert.alert(
        'Batas Pembelian',
        `Maksimal pembelian kategori ini adalah ${maximum} tiket.`
      );
      return;
    }

    setQuantity((previous) => previous + 1);
  };

  const decreaseQuantity = () => {
    if (quantity > 1) {
      setQuantity((previous) => previous - 1);
    }
  };

  const handleContinue = () => {
    if (!selectedTicket) {
      Alert.alert('Pilih Tiket', 'Silakan pilih kategori tiket terlebih dahulu.');
      return;
    }

    if (quantity < 1) {
      Alert.alert('Jumlah Tiket', 'Jumlah tiket minimal adalah 1.');
      return;
    }

    router.push({
      pathname: '/checkout',
      params: {
        eventId: String(event?.id),
        ticketCategoryId: String(selectedTicket.id),
        quantity: String(quantity),
      },
    });
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <StatusBar style="dark" />
        <ActivityIndicator size="large" color={COLORS.primary} />
        <Text style={styles.loadingText}>Memuat detail event...</Text>
      </SafeAreaView>
    );
  }

  if (error || !event) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <StatusBar style="dark" />
        <Text style={styles.errorTitle}>Oops!</Text>
        <Text style={styles.errorText}>
          {error || 'Event tidak ditemukan.'}
        </Text>

        <Pressable
          style={styles.retryButton}
          onPress={() => {
            setLoading(true);
            loadEventDetail();
          }}
        >
          <Text style={styles.retryButtonText}>Coba Lagi</Text>
        </Pressable>

        <Pressable onPress={() => router.back()}>
          <Text style={styles.backText}>Kembali</Text>
        </Pressable>
      </SafeAreaView>
    );
  }

  const posterUri = getPosterUrl();

  const totalPrice = selectedTicket
    ? Number(selectedTicket.price) * quantity
    : 0;

  return (
    <SafeAreaView style={styles.container}>
      <StatusBar style="dark" />

      <View style={styles.header}>
        <Pressable
          style={styles.backButton}
          onPress={() => router.back()}
        >
          <Text style={styles.backButtonText}>‹</Text>
        </Pressable>

        <Text style={styles.headerTitle}>Event Detail</Text>

        <View style={{ width: 40 }} />
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={onRefresh}
            colors={[COLORS.primary]}
          />
        }
      >
        {posterUri ? (
          <Image
            source={{ uri: posterUri }}
            style={styles.poster}
            resizeMode="cover"
          />
        ) : (
          <View style={styles.posterPlaceholder}>
            <Text style={styles.placeholderText}>No Poster Available</Text>
          </View>
        )}

        <View style={styles.content}>
          <Text style={styles.artistName}>
            {event.artist_name || 'Artist'}
          </Text>

          <Text style={styles.eventName}>{event.event_name}</Text>

          <View style={styles.infoCard}>
            <View style={styles.infoItem}>
              <View style={styles.infoIcon}>
                <Text style={styles.iconText}>▦</Text>
              </View>

              <View style={styles.infoTextContainer}>
                <Text style={styles.infoLabel}>Tanggal Event</Text>
                <Text style={styles.infoValue}>
                  {formatDate(event.event_date)}
                </Text>
              </View>
            </View>

            <View style={styles.infoDivider} />

            <View style={styles.infoItem}>
              <View style={styles.infoIcon}>
                <Text style={styles.iconText}>◷</Text>
              </View>

              <View style={styles.infoTextContainer}>
                <Text style={styles.infoLabel}>Waktu</Text>
                <Text style={styles.infoValue}>
                  {formatTime(event.start_time) || '-'}
                  {event.end_time
                    ? ` - ${formatTime(event.end_time)}`
                    : ''}
                </Text>
              </View>
            </View>

            <View style={styles.infoDivider} />

            <View style={styles.infoItem}>
              <View style={styles.infoIcon}>
                <Text style={styles.iconText}>⌖</Text>
              </View>

              <View style={styles.infoTextContainer}>
                <Text style={styles.infoLabel}>Lokasi</Text>
                <Text style={styles.infoValue}>{event.venue || '-'}</Text>
                {event.address ? (
                  <Text style={styles.addressText}>{event.address}</Text>
                ) : null}
              </View>
            </View>
          </View>

          {event.description ? (
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>About Event</Text>
              <Text style={styles.description}>
                {event.description}
              </Text>
            </View>
          ) : null}

          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Pilih Tiket</Text>
            <Text style={styles.sectionSubtitle}>
              Pilih kategori tiket yang ingin kamu beli.
            </Text>

            {tickets.length === 0 ? (
              <View style={styles.emptyCard}>
                <Text style={styles.emptyTitle}>
                  Belum Ada Tiket
                </Text>
                <Text style={styles.emptyText}>
                  Kategori tiket untuk event ini belum tersedia.
                </Text>
              </View>
            ) : (
              tickets.map((ticket) => {
                const isSelected = selectedTicket?.id === ticket.id;
                const available = Number(ticket.available_qty || 0);
                const isSoldOut = available <= 0;

                return (
                  <Pressable
                    key={ticket.id}
                    style={[
                      styles.ticketCard,
                      isSelected && styles.ticketCardSelected,
                      isSoldOut && styles.ticketCardDisabled,
                    ]}
                    onPress={() => handleSelectTicket(ticket)}
                    disabled={isSoldOut}
                  >
                    <View style={styles.ticketTop}>
                      <View style={styles.ticketNameContainer}>
                        <Text style={styles.ticketName}>
                          {ticket.ticket_name}
                        </Text>

                        <Text style={styles.ticketQuota}>
                          {isSoldOut
                            ? 'Sold Out'
                            : `${available} tiket tersedia`}
                        </Text>
                      </View>

                      <View
                        style={[
                          styles.radioOuter,
                          isSelected && styles.radioOuterSelected,
                        ]}
                      >
                        {isSelected ? (
                          <View style={styles.radioInner} />
                        ) : null}
                      </View>
                    </View>

                    <View style={styles.ticketBottom}>
                      <Text style={styles.ticketPrice}>
                        {formatPrice(Number(ticket.price))}
                      </Text>

                      <Text style={styles.perTicket}>/ tiket</Text>
                    </View>
                  </Pressable>
                );
              })
            )}
          </View>

          {selectedTicket ? (
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>Jumlah Tiket</Text>

              <View style={styles.quantityCard}>
                <View>
                  <Text style={styles.quantityLabel}>
                    {selectedTicket.ticket_name}
                  </Text>
                  <Text style={styles.quantityDescription}>
                    Maksimal{' '}
                    {Math.min(
                      Number(selectedTicket.available_qty),
                      Number(selectedTicket.max_per_order || 4)
                    )}{' '}
                    tiket per pesanan
                  </Text>
                </View>

                <View style={styles.quantityControls}>
                  <Pressable
                    style={[
                      styles.quantityButton,
                      quantity <= 1 && styles.quantityButtonDisabled,
                    ]}
                    onPress={decreaseQuantity}
                    disabled={quantity <= 1}
                  >
                    <Text style={styles.quantityButtonText}>−</Text>
                  </Pressable>

                  <Text style={styles.quantityValue}>{quantity}</Text>

                  <Pressable
                    style={styles.quantityButton}
                    onPress={increaseQuantity}
                  >
                    <Text style={styles.quantityButtonText}>+</Text>
                  </Pressable>
                </View>
              </View>

              <View style={styles.totalCard}>
                <Text style={styles.totalLabel}>Total Harga Tiket</Text>
                <Text style={styles.totalPrice}>
                  {formatPrice(totalPrice)}
                </Text>
              </View>
            </View>
          ) : null}

          <View style={{ height: 30 }} />
        </View>
      </ScrollView>

      <View style={styles.bottomContainer}>
        <View style={styles.bottomPriceContainer}>
          <Text style={styles.bottomLabel}>Total Harga</Text>
          <Text style={styles.bottomPrice}>
            {formatPrice(totalPrice)}
          </Text>
        </View>

        <Pressable
          style={[
            styles.continueButton,
            !selectedTicket && styles.continueButtonDisabled,
          ]}
          onPress={handleContinue}
          disabled={!selectedTicket}
        >
          <Text style={styles.continueButtonText}>
            Lanjutkan →
          </Text>
        </Pressable>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.background,
  },
  loadingContainer: {
    flex: 1,
    backgroundColor: COLORS.background,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 25,
  },
  loadingText: {
    marginTop: 12,
    color: COLORS.secondary,
    fontSize: 14,
  },
  errorTitle: {
    fontSize: 24,
    fontWeight: 'bold',
    color: COLORS.text,
    marginBottom: 10,
  },
  errorText: {
    color: COLORS.secondary,
    textAlign: 'center',
    marginBottom: 20,
  },
  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 25,
    paddingVertical: 12,
    borderRadius: 10,
    marginBottom: 15,
  },
  retryButtonText: {
    color: COLORS.white,
    fontWeight: 'bold',
  },
  backText: {
    color: COLORS.primary,
    fontWeight: '600',
  },
  header: {
    height: 58,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 18,
    backgroundColor: COLORS.white,
  },
  backButton: {
    width: 40,
    height: 40,
    justifyContent: 'center',
    alignItems: 'center',
  },
  backButtonText: {
    fontSize: 34,
    color: COLORS.text,
    lineHeight: 38,
  },
  headerTitle: {
    fontSize: 17,
    fontWeight: 'bold',
    color: COLORS.text,
  },
  poster: {
    width: '100%',
    height: 240,
    backgroundColor: COLORS.border,
  },
  posterPlaceholder: {
    width: '100%',
    height: 240,
    backgroundColor: COLORS.primaryLight,
    justifyContent: 'center',
    alignItems: 'center',
  },
  placeholderText: {
    color: COLORS.secondary,
  },
  content: {
    padding: 18,
  },
  artistName: {
    color: COLORS.primary,
    fontSize: 14,
    fontWeight: 'bold',
    marginBottom: 7,
  },
  eventName: {
    color: COLORS.text,
    fontSize: 23,
    fontWeight: 'bold',
    lineHeight: 30,
    marginBottom: 18,
  },
  infoCard: {
    backgroundColor: COLORS.white,
    borderRadius: 14,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  infoItem: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    paddingVertical: 7,
  },
  infoIcon: {
    width: 38,
    height: 38,
    borderRadius: 10,
    backgroundColor: COLORS.primaryLight,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  iconText: {
    color: COLORS.primary,
    fontSize: 20,
    fontWeight: 'bold',
  },
  infoTextContainer: {
    flex: 1,
    paddingTop: 2,
  },
  infoLabel: {
    color: COLORS.secondary,
    fontSize: 12,
    marginBottom: 4,
  },
  infoValue: {
    color: COLORS.text,
    fontSize: 14,
    fontWeight: '600',
  },
  addressText: {
    color: COLORS.secondary,
    fontSize: 12,
    marginTop: 4,
  },
  infoDivider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: 5,
  },
  section: {
    marginTop: 25,
  },
  sectionTitle: {
    color: COLORS.text,
    fontSize: 18,
    fontWeight: 'bold',
    marginBottom: 7,
  },
  sectionSubtitle: {
    color: COLORS.secondary,
    fontSize: 13,
    marginBottom: 14,
  },
  description: {
    color: COLORS.secondary,
    fontSize: 14,
    lineHeight: 23,
  },
  emptyCard: {
    backgroundColor: COLORS.white,
    padding: 22,
    borderRadius: 12,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  emptyTitle: {
    color: COLORS.text,
    fontSize: 15,
    fontWeight: 'bold',
    marginBottom: 6,
  },
  emptyText: {
    color: COLORS.secondary,
    fontSize: 13,
    textAlign: 'center',
  },
  ticketCard: {
    backgroundColor: COLORS.white,
    borderWidth: 1.5,
    borderColor: COLORS.border,
    borderRadius: 13,
    padding: 16,
    marginBottom: 12,
  },
  ticketCardSelected: {
    borderColor: COLORS.primary,
    backgroundColor: '#FBF9FF',
  },
  ticketCardDisabled: {
    opacity: 0.5,
  },
  ticketTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  ticketNameContainer: {
    flex: 1,
  },
  ticketName: {
    fontSize: 16,
    fontWeight: 'bold',
    color: COLORS.text,
  },
  ticketQuota: {
    color: COLORS.secondary,
    fontSize: 12,
    marginTop: 5,
  },
  radioOuter: {
    width: 21,
    height: 21,
    borderRadius: 11,
    borderWidth: 1.5,
    borderColor: COLORS.disabled,
    justifyContent: 'center',
    alignItems: 'center',
  },
  radioOuterSelected: {
    borderColor: COLORS.primary,
  },
  radioInner: {
    width: 11,
    height: 11,
    borderRadius: 6,
    backgroundColor: COLORS.primary,
  },
  ticketBottom: {
    flexDirection: 'row',
    alignItems: 'baseline',
    marginTop: 15,
  },
  ticketPrice: {
    fontSize: 17,
    fontWeight: 'bold',
    color: COLORS.primary,
  },
  perTicket: {
    fontSize: 12,
    color: COLORS.secondary,
    marginLeft: 5,
  },
  quantityCard: {
    backgroundColor: COLORS.white,
    borderRadius: 13,
    padding: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  quantityLabel: {
    color: COLORS.text,
    fontWeight: 'bold',
    fontSize: 14,
  },
  quantityDescription: {
    color: COLORS.secondary,
    fontSize: 11,
    marginTop: 5,
  },
  quantityControls: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 13,
  },
  quantityButton: {
    width: 34,
    height: 34,
    borderRadius: 9,
    backgroundColor: COLORS.primaryLight,
    justifyContent: 'center',
    alignItems: 'center',
  },
  quantityButtonDisabled: {
    opacity: 0.4,
  },
  quantityButtonText: {
    color: COLORS.primary,
    fontSize: 22,
    fontWeight: 'bold',
  },
  quantityValue: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
    minWidth: 15,
    textAlign: 'center',
  },
  totalCard: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    backgroundColor: COLORS.primaryLight,
    borderRadius: 12,
    padding: 15,
    marginTop: 12,
  },
  totalLabel: {
    color: COLORS.text,
    fontSize: 13,
    fontWeight: '600',
  },
  totalPrice: {
    color: COLORS.primary,
    fontSize: 16,
    fontWeight: 'bold',
  },
  bottomContainer: {
    backgroundColor: COLORS.white,
    paddingHorizontal: 18,
    paddingVertical: 14,
    paddingBottom: 18,
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 12,
  },
  bottomPriceContainer: {
    flex: 1,
  },
  bottomLabel: {
    color: COLORS.secondary,
    fontSize: 11,
    marginBottom: 5,
  },
  bottomPrice: {
    color: COLORS.text,
    fontSize: 17,
    fontWeight: 'bold',
  },
  continueButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 22,
    paddingVertical: 15,
    borderRadius: 11,
    alignItems: 'center',
  },
  continueButtonDisabled: {
    backgroundColor: COLORS.disabled,
  },
  continueButtonText: {
    color: COLORS.white,
    fontWeight: 'bold',
    fontSize: 13,
  },
});
