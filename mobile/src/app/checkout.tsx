
import { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  Alert,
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
  artist_name?: string;
  description?: string;
  event_date: string;
  start_time?: string;
  end_time?: string;
  venue: string;
  address?: string;
};

type TicketCategory = {
  id: number;
  event_id: number;
  ticket_name: string;
  price: number;
  available_qty: number;
  max_per_order: number;
};

export default function CheckoutScreen() {
  const router = useRouter();

  const {
    eventId,
    ticketCategoryId,
    quantity,
  } = useLocalSearchParams<{
    eventId: string;
    ticketCategoryId: string;
    quantity: string;
  }>();

  const [event, setEvent] = useState<Event | null>(null);
  const [ticket, setTicket] = useState<TicketCategory | null>(null);

  const [loading, setLoading] = useState(true);
  const [processing, setProcessing] = useState(false);

  const [error, setError] = useState('');

  const ticketQuantity = Math.max(1, Number(quantity || 1));

  const formatPrice = (price: number) => {
    return 'Rp ' + Number(price || 0).toLocaleString('id-ID');
  };

  const formatDate = (date: string) => {
    if (!date) return '-';

    const parsedDate = new Date(date);

    if (isNaN(parsedDate.getTime())) {
      return date;
    }

    return parsedDate.toLocaleDateString('id-ID', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
  };

  const loadCheckoutData = useCallback(async () => {
    try {
      setError('');

      if (!eventId || !ticketCategoryId) {
        throw new Error('Data pemesanan tidak lengkap.');
      }

      const token = await AsyncStorage.getItem('authToken');

      if (!token) {
        throw new Error('Silakan login terlebih dahulu.');
      }

      const headers: Record<string, string> = {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
      };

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
          eventResult.message || 'Gagal mengambil informasi event.'
        );
      }

      if (!ticketResponse.ok) {
        throw new Error(
          ticketResult.message || 'Gagal mengambil informasi tiket.'
        );
      }

      const eventData =
        eventResult.data?.event || eventResult.data;

      const ticketData =
        ticketResult.data?.tickets ||
        ticketResult.data ||
        eventResult.data?.tickets ||
        [];

      if (!eventData || !eventData.id) {
        throw new Error('Data event tidak ditemukan.');
      }

      if (!Array.isArray(ticketData)) {
        throw new Error('Format data kategori tiket tidak valid.');
      }

      const selectedTicket = ticketData.find(
        (item: TicketCategory) =>
          String(item.id) === String(ticketCategoryId)
      );

      if (!selectedTicket) {
        throw new Error('Kategori tiket tidak ditemukan.');
      }

      setEvent(eventData);
      setTicket(selectedTicket);
    } catch (err: any) {
      console.error('Checkout Data Error:', err);
      setError(err.message || 'Terjadi kesalahan saat memuat checkout.');
    } finally {
      setLoading(false);
    }
  }, [eventId, ticketCategoryId]);

  useEffect(() => {
    loadCheckoutData();
  }, [loadCheckoutData]);

  const subtotal = ticket
    ? Number(ticket.price) * ticketQuantity
    : 0;

  const adminFee = 0;
  const totalAmount = subtotal + adminFee;

  const handleCreateBooking = async () => {
    if (!event || !ticket) {
      Alert.alert('Error', 'Informasi pemesanan belum lengkap.');
      return;
    }

    if (processing) return;

    try {
      setProcessing(true);

      const token = await AsyncStorage.getItem('authToken');

      if (!token) {
        Alert.alert(
          'Login Diperlukan',
          'Silakan login terlebih dahulu untuk melakukan pemesanan.'
        );

        router.replace('/auth/login' as any);
        return;
      }

      const response = await fetch(
        `${API_BASE_URL}/api/v1/customer/bookings/create`,
        {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({
            ticket_category_id: Number(ticketCategoryId),
            quantity: ticketQuantity,
          }),
        }
      );

      const result = await response.json();

      console.log('Create Booking Response:', result);

      if (!response.ok) {
        throw new Error(
          result.message ||
          result.messages?.error ||
          'Gagal membuat pemesanan.'
        );
      }

      const bookingData = result.data || result;

      // Pastikan ID booking tersedia.
      const createdBookingId =
        bookingData.booking_id || bookingData.id;

      if (!createdBookingId) {
        throw new Error(
          'Booking berhasil diproses, tetapi ID booking tidak ditemukan pada respons API.'
        );
      }

      // Arahkan pengguna ke halaman pembayaran.
      router.replace({
        pathname: '/payment',
        params: {
          bookingId: String(createdBookingId),
          bookingCode: String(
            bookingData.booking_code || '-'
          ),
          eventName: String(
            bookingData.event_name || event.event_name
          ),
          ticketName: String(
            bookingData.ticket_name || ticket.ticket_name
          ),
          quantity: String(
            bookingData.quantity || ticketQuantity
          ),
          totalAmount: String(
            bookingData.total_amount || totalAmount
          ),
          expiredAt: String(
            bookingData.expired_at || ''
          ),
        },
      });

    } catch (err: any) {
      console.error('Create Booking Error:', err);

      Alert.alert(
        'Pemesanan Gagal',
        err.message || 'Terjadi kesalahan saat membuat pemesanan.'
      );
    } finally {
      setProcessing(false);
    }
  };

  if (loading) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <StatusBar style="dark" />

        <ActivityIndicator
          size="large"
          color={COLORS.primary}
        />

        <Text style={styles.loadingText}>
          Memuat ringkasan pesanan...
        </Text>
      </SafeAreaView>
    );
  }

  if (error || !event || !ticket) {
    return (
      <SafeAreaView style={styles.loadingContainer}>
        <StatusBar style="dark" />

        <Text style={styles.errorTitle}>
          Oops!
        </Text>

        <Text style={styles.errorText}>
          {error || 'Data checkout tidak ditemukan.'}
        </Text>

        <Pressable
          style={styles.retryButton}
          onPress={() => {
            setLoading(true);
            loadCheckoutData();
          }}
        >
          <Text style={styles.retryButtonText}>
            Coba Lagi
          </Text>
        </Pressable>

        <Pressable onPress={() => router.back()}>
          <Text style={styles.backText}>
            Kembali
          </Text>
        </Pressable>
      </SafeAreaView>
    );
  }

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

        <Text style={styles.headerTitle}>
          Checkout
        </Text>

        <View style={{ width: 40 }} />
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        <View style={styles.stepContainer}>
          <View style={styles.stepItem}>
            <View style={styles.stepCompleted}>
              <Text style={styles.stepNumberCompleted}>✓</Text>
            </View>

            <Text style={styles.stepText}>
              Pilih Tiket
            </Text>
          </View>

          <View style={styles.stepLine} />

          <View style={styles.stepItem}>
            <View style={styles.stepActive}>
              <Text style={styles.stepNumberActive}>2</Text>
            </View>

            <Text style={styles.stepTextActive}>
              Checkout
            </Text>
          </View>

          <View style={styles.stepLine} />

          <View style={styles.stepItem}>
            <View style={styles.stepInactive}>
              <Text style={styles.stepNumberInactive}>3</Text>
            </View>

            <Text style={styles.stepText}>
              Selesai
            </Text>
          </View>
        </View>

        <Text style={styles.pageTitle}>
          Ringkasan Pesanan
        </Text>

        <Text style={styles.pageSubtitle}>
          Periksa kembali detail pesanan sebelum melanjutkan.
        </Text>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>
            Informasi Event
          </Text>

          <Text style={styles.artistName}>
            {event.artist_name || 'Artist'}
          </Text>

          <Text style={styles.eventName}>
            {event.event_name}
          </Text>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Tanggal
            </Text>

            <Text style={styles.infoValue}>
              {formatDate(event.event_date)}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Waktu
            </Text>

            <Text style={styles.infoValue}>
              {event.start_time
                ? event.start_time.substring(0, 5)
                : '-'}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Venue
            </Text>

            <Text style={styles.infoValue}>
              {event.venue || '-'}
            </Text>
          </View>

          {event.address ? (
            <View style={styles.infoRow}>
              <Text style={styles.infoLabel}>
                Alamat
              </Text>

              <Text style={styles.infoValue}>
                {event.address}
              </Text>
            </View>
          ) : null}
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>
            Detail Tiket
          </Text>

          <View style={styles.ticketHeader}>
            <View style={styles.ticketIcon}>
              <Text style={styles.ticketIconText}>
                ♫
              </Text>
            </View>

            <View style={styles.ticketInfo}>
              <Text style={styles.ticketName}>
                {ticket.ticket_name}
              </Text>

              <Text style={styles.ticketQuantity}>
                {ticketQuantity} tiket
              </Text>
            </View>
          </View>

          <View style={styles.divider} />

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Harga per tiket
            </Text>

            <Text style={styles.infoValue}>
              {formatPrice(Number(ticket.price))}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Jumlah tiket
            </Text>

            <Text style={styles.infoValue}>
              {ticketQuantity} tiket
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Subtotal
            </Text>

            <Text style={styles.infoValue}>
              {formatPrice(subtotal)}
            </Text>
          </View>
        </View>

        <View style={styles.card}>
          <Text style={styles.cardTitle}>
            Rincian Pembayaran
          </Text>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Subtotal tiket
            </Text>

            <Text style={styles.infoValue}>
              {formatPrice(subtotal)}
            </Text>
          </View>

          <View style={styles.infoRow}>
            <Text style={styles.infoLabel}>
              Biaya admin
            </Text>

            <Text style={styles.infoValue}>
              {formatPrice(adminFee)}
            </Text>
          </View>

          <View style={styles.divider} />

          <View style={styles.totalRow}>
            <Text style={styles.totalLabel}>
              Total Pembayaran
            </Text>

            <Text style={styles.totalPrice}>
              {formatPrice(totalAmount)}
            </Text>
          </View>
        </View>

        <View style={styles.noticeCard}>
          <Text style={styles.noticeTitle}>
            Perhatian
          </Text>

          <Text style={styles.noticeText}>
            Setelah pemesanan dibuat, tiket akan memiliki status
            Pending. Selesaikan pembayaran sesuai batas waktu
            yang ditentukan agar pesanan tidak kedaluwarsa.
          </Text>

          <Text style={styles.noticeText}>
            Setelah menekan Buat Pesanan, kamu akan diarahkan
            ke halaman pembayaran untuk memilih metode pembayaran.
          </Text>
        </View>

        <View style={{ height: 20 }} />
      </ScrollView>

      <View style={styles.bottomContainer}>
        <View style={styles.bottomPriceContainer}>
          <Text style={styles.bottomLabel}>
            Total Pembayaran
          </Text>

          <Text style={styles.bottomPrice}>
            {formatPrice(totalAmount)}
          </Text>
        </View>

        <Pressable
          style={[
            styles.confirmButton,
            processing && styles.confirmButtonDisabled,
          ]}
          onPress={handleCreateBooking}
          disabled={processing}
        >
          {processing ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={styles.confirmButtonText}>
              Buat Pesanan →
            </Text>
          )}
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
  scrollContent: {
    padding: 18,
    paddingBottom: 25,
  },
  stepContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 25,
  },
  stepItem: {
    alignItems: 'center',
    gap: 6,
  },
  stepCompleted: {
    width: 29,
    height: 29,
    borderRadius: 15,
    backgroundColor: COLORS.green,
    justifyContent: 'center',
    alignItems: 'center',
  },
  stepNumberCompleted: {
    color: COLORS.white,
    fontWeight: 'bold',
  },
  stepActive: {
    width: 29,
    height: 29,
    borderRadius: 15,
    backgroundColor: COLORS.primary,
    justifyContent: 'center',
    alignItems: 'center',
  },
  stepNumberActive: {
    color: COLORS.white,
    fontWeight: 'bold',
  },
  stepInactive: {
    width: 29,
    height: 29,
    borderRadius: 15,
    backgroundColor: COLORS.border,
    justifyContent: 'center',
    alignItems: 'center',
  },
  stepNumberInactive: {
    color: COLORS.secondary,
    fontWeight: 'bold',
  },
  stepText: {
    fontSize: 10,
    color: COLORS.secondary,
  },
  stepTextActive: {
    fontSize: 10,
    color: COLORS.primary,
    fontWeight: 'bold',
  },
  stepLine: {
    height: 2,
    width: 35,
    backgroundColor: COLORS.border,
    marginHorizontal: 8,
    marginBottom: 18,
  },
  pageTitle: {
    fontSize: 22,
    fontWeight: 'bold',
    color: COLORS.text,
  },
  pageSubtitle: {
    fontSize: 13,
    color: COLORS.secondary,
    marginTop: 6,
    marginBottom: 18,
  },
  card: {
    backgroundColor: COLORS.white,
    borderRadius: 14,
    padding: 17,
    marginBottom: 15,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  cardTitle: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
    marginBottom: 15,
  },
  artistName: {
    color: COLORS.primary,
    fontSize: 13,
    fontWeight: 'bold',
    marginBottom: 5,
  },
  eventName: {
    color: COLORS.text,
    fontSize: 17,
    fontWeight: 'bold',
    lineHeight: 24,
    marginBottom: 15,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginVertical: 7,
    gap: 12,
  },
  infoLabel: {
    color: COLORS.secondary,
    fontSize: 13,
    flex: 1,
  },
  infoValue: {
    color: COLORS.text,
    fontSize: 13,
    fontWeight: '600',
    flex: 1.5,
    textAlign: 'right',
  },
  ticketHeader: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  ticketIcon: {
    width: 45,
    height: 45,
    borderRadius: 11,
    backgroundColor: COLORS.primaryLight,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  ticketIconText: {
    fontSize: 23,
    color: COLORS.primary,
    fontWeight: 'bold',
  },
  ticketInfo: {
    flex: 1,
  },
  ticketName: {
    fontSize: 15,
    fontWeight: 'bold',
    color: COLORS.text,
  },
  ticketQuantity: {
    fontSize: 12,
    color: COLORS.secondary,
    marginTop: 5,
  },
  divider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: 14,
  },
  totalRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 3,
  },
  totalLabel: {
    fontSize: 14,
    fontWeight: 'bold',
    color: COLORS.text,
    flex: 1,
  },
  totalPrice: {
    fontSize: 17,
    fontWeight: 'bold',
    color: COLORS.primary,
  },
  noticeCard: {
    backgroundColor: '#FFF7ED',
    borderRadius: 12,
    padding: 15,
    borderWidth: 1,
    borderColor: '#FED7AA',
  },
  noticeTitle: {
    fontSize: 14,
    fontWeight: 'bold',
    color: '#9A3412',
    marginBottom: 7,
  },
  noticeText: {
    fontSize: 12,
    color: '#9A3412',
    lineHeight: 19,
    marginBottom: 5,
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
  confirmButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 19,
    paddingVertical: 15,
    borderRadius: 11,
    alignItems: 'center',
    justifyContent: 'center',
    minWidth: 145,
  },
  confirmButtonDisabled: {
    opacity: 0.6,
  },
  confirmButtonText: {
    color: COLORS.white,
    fontWeight: 'bold',
    fontSize: 13,
  },
});
